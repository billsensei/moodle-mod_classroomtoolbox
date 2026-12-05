// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Scoreboard: teachers add teams or names and give points; everyone sees a ranked, auto-refreshing board.
 *
 * @module     mod_classroomtoolbox/scoreboard
 * @copyright  2026 Bill <wrwjpn@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';
import Pending from 'core/pending';
import * as store from 'mod_classroomtoolbox/store';
import {readableText} from 'mod_classroomtoolbox/colour';
import * as fullfit from 'mod_classroomtoolbox/fullfit';

const POLL_MS = 5000;
const MAX_POLL_MS = 30000;
const MAX_FAILED_POLLS = 3;

/**
 * Ranks with ties sharing a place (1, 1, 3).
 *
 * @param {Object[]} entries Entries sorted by points, highest first.
 * @returns {number[]} Rank for each entry.
 */
export const ranks = (entries) => entries.map((entry) => 1 + entries.filter((other) => other.score > entry.score).length);

/**
 * Initialise the scoreboard.
 *
 * The entries, names and language strings are read from the data-config attribute of the tool.
 */
export const init = () => {
    const root = document.querySelector('[data-region="scoreboard"]');
    if (!root) {
        return;
    }
    // The names, groups and words arrive in a data attribute: too much for the arguments of js_call_amd().
    let config;
    try {
        config = JSON.parse(root.dataset.config);
    } catch (e) {
        return;
    }
    const strings = config.strings;
    const canManage = config.canmanage;
    const list = root.querySelector('[data-region="score-list"]');
    const emptyEl = root.querySelector('[data-region="score-empty"]');
    // In full screen the blocks fill the screen: the text is sized so that every block is visible.
    fullfit.keepFitted(list, fullfit.fitter(list, {max: 48}), true);
    const liveEl = root.querySelector('[data-region="score-live"]');
    const stepInput = root.querySelector('[data-region="score-step"]');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const fill = (text, value) => text.replace('{$a}', () => value);

    let entries = config.entries;
    let busy = false;
    let failedPolls = 0;
    let delay = POLL_MS;
    let timer = null;
    // The groups made on the Group generator tab, for "Add generated groups" (none until the teacher has made some).
    let generated = [];
    // Their names, as the teacher has typed them on the Group generator tab.
    let generatedNames = [];
    const addGenerated = root.querySelector('[data-action="score-add-generated"]');
    const syncGenerated = () => {
        if (addGenerated) {
            addGenerated.disabled = generated.length === 0 || entries.length >= config.maxentries;
            root.querySelector('[data-region="score-generated-hint"]').hidden = generated.length > 0;
        }
    };

    const step = () => Math.max(1, Math.min(100, parseInt(stepInput ? stepInput.value : '1', 10) || 1));
    // The points-per-click setting and the name format for "Add participants" are remembered in this browser.
    const formatSelect = root.querySelector('[data-region="score-nameformat"]');
    const membersBox = root.querySelector('[data-region="score-includemembers"]');
    const saveSettings = () => store.save('scoreboard', {
        step: step(),
        nameformat: formatSelect ? formatSelect.value : null,
        includemembers: membersBox ? membersBox.checked : false,
    });
    if (membersBox) {
        // Whether "Add generated groups" also copies the people of each group (off to begin with: only the group names).
        membersBox.checked = store.load('scoreboard').includemembers === true;
        membersBox.addEventListener('change', saveSettings);
    }
    if (stepInput) {
        const savedStep = store.load('scoreboard').step;
        if (Number.isInteger(savedStep) && savedStep >= 1 && savedStep <= 100) {
            stepInput.value = String(savedStep);
        }
        stepInput.addEventListener('change', saveSettings);
    }

    const announce = (text) => {
        liveEl.textContent = '';
        window.setTimeout(() => {
            liveEl.textContent = text;
        }, 50);
    };

    const button = (className, text, label, action, id) => {
        const el = document.createElement('button');
        el.type = 'button';
        el.className = className;
        el.textContent = text;
        el.setAttribute('aria-label', label);
        el.dataset.action = action;
        el.dataset.id = String(id);
        return el;
    };

    let call;

    // Each entry is a block in a colour of the activity's colour scheme, as the groups are on the Group generator tab. The
    // colour follows the order in which the entries were added (not their rank), so a block keeps its colour while the
    // points move it up and down; groups added to an empty board take the same colours as on the Group generator tab.
    const colourOf = (entry) => {
        const colours = config.colors;
        const position = entries.filter((other) => other.id < entry.id).length;
        return colours[position % colours.length];
    };

    const buildRow = (entry, rank) => {
        const item = document.createElement('li');
        item.className = 'mod_classroomtoolbox-score-row';
        item.dataset.id = String(entry.id);
        const background = colourOf(entry);
        item.style.backgroundColor = background;
        item.style.color = readableText(background);

        // The top of the block: the place on the left and, for a teacher, the button that removes the entry on the right.
        const head = document.createElement('div');
        head.className = 'mod_classroomtoolbox-score-head';
        const rankEl = document.createElement('span');
        rankEl.className = 'mod_classroomtoolbox-score-rank';
        // The digit is for the eyes; the hidden text says "Place 1" to a screen reader.
        const digit = document.createElement('span');
        digit.setAttribute('aria-hidden', 'true');
        digit.textContent = String(rank);
        const spoken = document.createElement('span');
        spoken.className = 'visually-hidden';
        spoken.textContent = fill(strings.score_rank, rank);
        rankEl.append(digit, spoken);
        head.append(rankEl);

        // The people in the team, when the entry has them (small text under the name).
        const peopleEl = entry.members ? document.createElement('p') : null;
        if (peopleEl) {
            peopleEl.className = 'mod_classroomtoolbox-score-members';
            peopleEl.textContent = entry.members;
        }

        if (!canManage) {
            const label = document.createElement('span');
            label.className = 'mod_classroomtoolbox-score-label';
            label.textContent = entry.label;
            const points = document.createElement('span');
            points.className = 'mod_classroomtoolbox-score-points';
            points.textContent = String(entry.score);
            item.append(head, label);
            if (peopleEl) {
                item.append(peopleEl);
            }
            item.append(points);
            return item;
        }

        // The name is a text box that grows with its text (the wrapper repeats the text, hidden, to give it its height),
        // so a long name wraps onto more lines instead of being cut off.
        const label = document.createElement('textarea');
        label.rows = 1;
        label.className = 'form-control mod_classroomtoolbox-score-label';
        label.value = entry.label;
        label.maxLength = config.maxlabel;
        const labelWrap = document.createElement('span');
        labelWrap.className = 'mod_classroomtoolbox-score-labelwrap';
        labelWrap.dataset.value = entry.label;
        labelWrap.append(label);
        label.addEventListener('input', () => {
            // One line of text: a line break (typed or pasted) becomes a space.
            label.value = label.value.replace(/\s*[\r\n]+\s*/g, ' ');
            labelWrap.dataset.value = label.value;
        });
        label.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                label.blur();
            }
        });
        label.setAttribute('aria-label', fill(strings.score_namefor, rank));
        label.dataset.id = String(entry.id);
        label.dataset.field = 'label';

        const points = document.createElement('input');
        points.type = 'number';
        points.className = 'form-control mod_classroomtoolbox-score-points-input';
        points.value = String(entry.score);
        points.setAttribute('aria-label', fill(strings.score_points, entry.label));
        points.dataset.id = String(entry.id);
        points.dataset.field = 'points';

        // Send only the field that changed, so renaming never overwrites points another teacher just gave.
        label.addEventListener('change', () => {
            call('mod_classroomtoolbox_update_score', {id: entry.id, label: label.value});
        });
        points.addEventListener('change', () => {
            const value = parseInt(points.value, 10);
            if (Number.isNaN(value)) {
                points.value = String(entry.score);
                return;
            }
            call('mod_classroomtoolbox_update_score', {id: entry.id, score: value});
        });

        const down = button('btn btn-secondary', '\u2212', fill(strings.score_down, entry.label), 'score-down', entry.id);
        const up = button('btn btn-primary', '+', fill(strings.score_up, entry.label), 'score-up', entry.id);
        const remove = button('btn btn-outline-danger btn-sm', '\u00d7', fill(strings.score_delete, entry.label),
            'score-delete', entry.id);
        down.addEventListener('click', () => call('mod_classroomtoolbox_change_score', {id: entry.id, delta: -step()}, entry));
        up.addEventListener('click', () => call('mod_classroomtoolbox_change_score', {id: entry.id, delta: step()}, entry));
        remove.addEventListener('click', () => call('mod_classroomtoolbox_delete_score', {id: entry.id}));
        head.append(remove);

        // The score is in the middle of the block and the minus and plus buttons are at the bottom.
        const controls = document.createElement('span');
        controls.className = 'mod_classroomtoolbox-score-controls';
        controls.append(down, up);
        item.append(head, labelWrap);
        if (peopleEl) {
            item.append(peopleEl);
        }
        item.append(points, controls);
        return item;
    };

    const render = () => {
        const focused = document.activeElement;
        const refocus = focused && list.contains(focused)
            ? {id: focused.dataset.id, action: focused.dataset.action, field: focused.dataset.field}
            : null;
        const before = new Map([...list.children].map((li) => {
            const box = li.getBoundingClientRect();
            return [li.dataset.id, {left: box.left, top: box.top}];
        }));

        list.textContent = '';
        const placed = ranks(entries);
        entries.forEach((entry, i) => list.append(buildRow(entry, placed[i])));
        let emptyText = '';
        if (entries.length === 0) {
            emptyText = canManage ? strings.score_empty : strings.score_emptyviewer;
        }
        emptyEl.textContent = emptyText;

        if (!reduceMotion) {
            [...list.children].forEach((li) => {
                const old = before.get(li.dataset.id);
                if (old === undefined) {
                    return;
                }
                const box = li.getBoundingClientRect();
                const shiftX = old.left - box.left;
                const shiftY = old.top - box.top;
                if (shiftX || shiftY) {
                    li.style.transition = 'none';
                    li.style.transform = 'translate(' + shiftX + 'px, ' + shiftY + 'px)';
                    window.requestAnimationFrame(() => {
                        li.style.transition = 'transform 0.4s ease';
                        li.style.transform = '';
                    });
                }
            });
        }
        if (refocus) {
            const selector = refocus.action
                ? '[data-id="' + refocus.id + '"][data-action="' + refocus.action + '"]'
                : '[data-id="' + refocus.id + '"][data-field="' + refocus.field + '"]';
            const target = list.querySelector(selector);
            if (target) {
                target.focus();
            }
        }
        root.querySelectorAll(
            '[data-region="score-add-form"] button:not([data-action="score-add-generated"]),' +
            ' [data-region="score-add-form"] input:not([data-region="score-includemembers"])'
        ).forEach((el) => {
            el.disabled = entries.length >= config.maxentries;
        });
        syncGenerated();
    };

    // Every teacher action is one AJAX call that returns the whole fresh list.
    call = async(methodname, args, entry = null) => {
        const pending = new Pending('mod_classroomtoolbox/scoreboard:' + methodname);
        busy = true;
        try {
            entries = await Ajax.call([{methodname, args: {toolboxid: config.toolboxid, ...args}}])[0];
            delay = POLL_MS;
            render();
            if (entry) {
                const now = entries.find((e) => e.id === entry.id);
                if (now) {
                    announce(strings.score_announce.replace('{$a->label}', () => now.label)
                        .replace('{$a->points}', () => now.score));
                }
            }
        } catch (error) {
            Notification.exception(error);
        } finally {
            busy = false;
            pending.resolve();
        }
    };

    if (canManage) {
        const form = root.querySelector('[data-region="score-add-form"]');
        const input = root.querySelector('[data-region="score-add-input"]');
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            const labels = input.value.split(/[,\n]/).map((s) => s.trim()).filter((s) => s !== '');
            if (labels.length) {
                input.value = '';
                call('mod_classroomtoolbox_add_scores', {labels});
            }
        });
        const addGroups = root.querySelector('[data-action="score-add-groups"]');
        if (addGroups) {
            addGroups.addEventListener('click', () => call('mod_classroomtoolbox_add_scores', {labels: config.groups}));
        }
        const addParticipants = root.querySelector('[data-action="score-add-participants"]');
        if (addParticipants) {
            // The names are added as the whole name, the first name or the last name, as chosen next to the button.
            const formats = config.participantformats;
            const savedFormat = store.load('scoreboard').nameformat;
            formatSelect.value = Object.prototype.hasOwnProperty.call(formats, savedFormat) ? savedFormat : config.nameformat;
            formatSelect.addEventListener('change', saveSettings);
            addParticipants.addEventListener('click', () => {
                const labels = formats[formatSelect.value] || config.participants;
                call('mod_classroomtoolbox_add_scores', {labels});
            });
        }
        // Import the groups made on the Group generator tab: one entry per group under its name, and when the box is ticked
        // the people of the group as well.
        if (addGenerated) {
            const shorten = (text, max) => {
                const chars = Array.from(text);
                return chars.length > max ? chars.slice(0, max - 1).join('') + '\u2026' : text;
            };
            const labelOf = (members, index) => shorten(
                generatedNames[index] || strings.groupgen_group.replace('{$a}', () => index + 1),
                config.maxlabel
            );
            const toolbox = root.closest('[data-region="toolbox"]');
            (toolbox || document).addEventListener('mod_classroomtoolbox:groups', (e) => {
                generated = e.detail.groups;
                generatedNames = e.detail.names || [];
                syncGenerated();
            });
            addGenerated.addEventListener('click', () => {
                const args = {labels: generated.map(labelOf)};
                if (membersBox && membersBox.checked) {
                    args.members = generated.map((people) => shorten(people.join(', '), config.maxmembers));
                }
                call('mod_classroomtoolbox_add_scores', args);
            });
        }
        root.querySelector('[data-action="score-reset"]').addEventListener('click', async() => {
            try {
                await Notification.saveCancelPromise(
                    strings.score_resettitle,
                    strings.score_resetquestion,
                    strings.score_resetconfirm
                );
            } catch (e) {
                return; // Cancelled.
            }
            call('mod_classroomtoolbox_reset_scores', {});
        });
        // Remove every team and name, after asking.
        root.querySelector('[data-action="score-clear"]').addEventListener('click', async() => {
            try {
                await Notification.saveCancelPromise(
                    strings.score_cleartitle,
                    strings.score_clearquestion,
                    strings.score_clearconfirm
                );
            } catch (e) {
                return; // Cancelled.
            }
            call('mod_classroomtoolbox_clear_scores', {});
        });
    }

    // Keep the board fresh for everyone, including a second teacher. It backs off while nothing changes, and is
    // skipped while the page or tab is hidden, a teacher is typing, or the viewer has paused updates.
    const pauseBox = root.querySelector('[data-action="score-pause"]');
    let poll;
    const schedule = () => {
        window.clearTimeout(timer);
        if (failedPolls < MAX_FAILED_POLLS) {
            timer = window.setTimeout(poll, delay);
        }
    };
    poll = async() => {
        const panel = root.closest('[data-region="tool-panel"]');
        // Typing in a text or number box pauses the refresh; a focused switch or button does not.
        const editing = canManage && root.contains(document.activeElement)
            && document.activeElement.matches('input:not([type="checkbox"])');
        if (busy || document.hidden || (panel && panel.hidden) || editing || (pauseBox && pauseBox.checked)) {
            schedule();
            return;
        }
        try {
            const fresh = await Ajax.call([{
                methodname: 'mod_classroomtoolbox_get_scores',
                args: {toolboxid: config.toolboxid},
            }])[0];
            failedPolls = 0;
            if (JSON.stringify(fresh) !== JSON.stringify(entries) && !busy) {
                entries = fresh;
                render();
                delay = POLL_MS;
            } else {
                delay = Math.min(delay * 1.5, MAX_POLL_MS);
            }
        } catch (e) {
            failedPolls++; // For example the session ended: stop asking after a few tries.
        }
        schedule();
    };
    const pollNow = () => {
        delay = POLL_MS;
        window.clearTimeout(timer);
        poll();
    };
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            pollNow();
        }
    });
    if (pauseBox) {
        pauseBox.addEventListener('change', () => {
            if (!pauseBox.checked) {
                pollNow();
            }
        });
    }
    schedule();

    render();
};
