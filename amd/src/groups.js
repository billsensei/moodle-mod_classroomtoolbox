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
 * Random group generator.
 *
 * @module     mod_classroomtoolbox/groups
 * @copyright  2026 Bill <wrwjpn@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {readableText} from 'mod_classroomtoolbox/colour';
import * as fullfit from 'mod_classroomtoolbox/fullfit';
import * as store from 'mod_classroomtoolbox/store';

// The longest group name the teacher can type.
const MAX_NAME = 40;

/**
 * Random float in [0, 1) from the browser's crypto source.
 *
 * @returns {number}
 */
const random = () => {
    const buf = new Uint32Array(1);
    window.crypto.getRandomValues(buf);
    return buf[0] / 4294967296;
};

/**
 * Shuffle the names and deal them into groups whose sizes differ by at most one.
 *
 * @param {string[]} names The people.
 * @param {string} mode 'count' (amount is the number of groups) or 'size' (amount is the people per group).
 * @param {number} amount A whole number of at least 1.
 * @param {Function} rand Random source returning a float in [0, 1).
 * @returns {string[][]} The groups (never more groups than people).
 */
export const partition = (names, mode, amount, rand = random) => {
    const list = [...names];
    for (let i = list.length - 1; i > 0; i--) {
        const j = Math.floor(rand() * (i + 1));
        [list[i], list[j]] = [list[j], list[i]];
    }
    if (list.length === 0) {
        return [];
    }
    const per = Math.max(1, Math.floor(amount) || 1);
    const count = mode === 'size' ? Math.ceil(list.length / per) : Math.min(per, list.length);
    const groups = Array.from({length: count}, () => []);
    list.forEach((name, i) => {
        groups[i % count].push(name);
    });
    return groups;
};

/**
 * Replace the {$a} placeholder in a language string.
 *
 * @param {string} text Language string.
 * @param {string|number} value Value to insert.
 * @returns {string}
 */
const fill = (text, value) => text.replace('{$a}', () => value);

/**
 * Initialise the group generator.
 *
 * The names, groups and language strings are read from the data-config attribute of the tool.
 */
export const init = () => {
    const root = document.querySelector('[data-region="groups"]');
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
    // The same participants in each name format (whole name, first name, last name); the teacher picks one on the tab.
    const formats = config.nameformats;
    const colours = config.scheme.colors;
    const groups = config.groups || [];
    const selected = new Set(groups.map((g) => g.id));
    const textarea = root.querySelector('[data-region="groupgen-names"]');
    const countEl = root.querySelector('[data-region="groupgen-count"]');
    const amountEl = root.querySelector('[data-region="groupgen-amount"]');
    const resultEl = root.querySelector('[data-region="groupgen-result"]');
    const liveEl = root.querySelector('[data-region="groupgen-live"]');
    const sideEl = root.querySelector('[data-region="groupgen-side"]');
    const toggleButton = root.querySelector('[data-action="groupgen-toggle"]');
    let lastGroups = [];
    // The group names: "Group 1", "Group 2" ... until the teacher types another (a group challenge, team names).
    let lastNames = [];

    // In full screen every group has to be visible without scrolling: the cards are laid out as a grid and the text
    // is made as large as the screen allows, then smaller until the whole grid fits (see mod_classroomtoolbox/fullfit).
    const fit = fullfit.fitter(resultEl);

    // Hide or show the names panel so the groups can use the whole width of the screen.
    const setNamesHidden = (hide) => {
        sideEl.hidden = hide;
        root.classList.toggle('mod_classroomtoolbox-sidehidden', hide);
        toggleButton.textContent = hide ? strings.shownames : strings.hidenames;
        toggleButton.setAttribute('aria-expanded', hide ? 'false' : 'true');
        fit();
    };

    // Settings from last time: the name format, the amount, how it is counted and which groups were ticked.
    const saved = store.load('groups');
    let format = Object.prototype.hasOwnProperty.call(formats, saved.nameformat) ? saved.nameformat : config.nameformat;
    const saveSettings = () => {
        const mode = root.querySelector('input[type="radio"]:checked');
        store.save('groups', {
            amount: parseInt(amountEl.value, 10) || 3,
            mode: mode ? mode.value : 'count',
            groups: [...selected],
            nameformat: format,
        });
    };
    if (Number.isInteger(saved.amount) && saved.amount >= 1 && saved.amount <= 100) {
        amountEl.value = String(saved.amount);
    }
    const savedMode = root.querySelector('input[type="radio"][value="' + (saved.mode === 'size' ? 'size' : 'count') + '"]');
    if (savedMode) {
        savedMode.checked = true;
    }
    if (Array.isArray(saved.groups) && groups.length > 0) {
        selected.clear();
        groups.filter((g) => saved.groups.includes(g.id)).forEach((g) => selected.add(g.id));
    }
    amountEl.addEventListener('change', saveSettings);
    root.querySelectorAll('input[type="radio"]').forEach((radio) => radio.addEventListener('change', saveSettings));

    const derive = () => formats[format]
        .filter((e) => e.groups === null || groups.length === 0 || e.groups.some((id) => selected.has(id)))
        .map((e) => e.name);

    const currentNames = () => textarea.value.split(/\r?\n/).map((n) => n.trim()).filter((n) => n !== '');

    const updateCount = () => {
        countEl.textContent = fill(strings.groupgen_peoplecount, currentNames().length);
    };

    const announce = (text) => {
        liveEl.textContent = '';
        window.setTimeout(() => {
            liveEl.textContent = text;
        }, 50);
    };

    const reset = () => {
        textarea.value = derive().join('\n');
        updateCount();
        setNamesHidden(false);
        toggleButton.hidden = lastGroups.length === 0;
    };

    // Tell the other tools which groups were generated (the scoreboard can import them), with their names. They exist
    // only in the open page.
    const share = () => {
        root.dispatchEvent(new CustomEvent('mod_classroomtoolbox:groups', {
            bubbles: true,
            detail: {groups: lastGroups.map((members) => [...members]), names: [...lastNames]},
        }));
    };

    const render = () => {
        resultEl.textContent = '';
        lastGroups.forEach((members, i) => {
            const card = document.createElement('div');
            card.className = 'card mod_classroomtoolbox-groupgen-card';
            // Each group gets its own colour from the activity's colour scheme, with text that stays readable on it.
            const background = colours[i % colours.length];
            card.style.backgroundColor = background;
            card.style.color = readableText(background);
            card.style.animationDelay = (i * 0.12) + 's';
            const head = document.createElement('div');
            head.className = 'card-header bg-transparent fw-bold d-flex align-items-baseline gap-2';
            // The name can be changed by typing in it; the number of people stays beside it. It is a box that grows
            // with its text (the wrapper repeats the text, hidden, to give it its height), so a long name wraps
            // instead of being cut off on the classroom screen.
            const nameWrap = document.createElement('span');
            nameWrap.className = 'mod_classroomtoolbox-groupgen-namewrap';
            nameWrap.dataset.value = lastNames[i];
            const nameInput = document.createElement('textarea');
            nameInput.rows = 1;
            nameInput.className = 'mod_classroomtoolbox-groupgen-name';
            nameInput.maxLength = MAX_NAME;
            nameInput.value = lastNames[i];
            nameInput.id = 'groupgen-name-' + i + '-' + Math.random().toString(36).slice(2, 8);
            const nameLabel = document.createElement('label');
            nameLabel.className = 'visually-hidden';
            nameLabel.htmlFor = nameInput.id;
            nameLabel.textContent = fill(strings.groupgen_renamegroup, i + 1);
            nameWrap.append(nameLabel, nameInput);
            nameInput.addEventListener('input', () => {
                // One line of text: a line break (typed or pasted) becomes a space.
                nameInput.value = nameInput.value.replace(/\s*[\r\n]+\s*/g, ' ');
                nameWrap.dataset.value = nameInput.value;
                lastNames[i] = nameInput.value.trim() || fill(strings.groupgen_group, i + 1);
                share();
                fit();
            });
            nameInput.addEventListener('change', () => {
                // An emptied name goes back to "Group n".
                nameInput.value = lastNames[i];
                nameWrap.dataset.value = lastNames[i];
                fit();
            });
            nameInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    nameInput.blur();
                }
            });
            const count = document.createElement('span');
            count.className = 'text-nowrap';
            count.textContent = '(' + members.length + ')';
            head.append(nameWrap, count);
            const list = document.createElement('ul');
            list.className = 'list-group list-group-flush';
            members.forEach((name) => {
                const item = document.createElement('li');
                item.className = 'list-group-item';
                item.textContent = name;
                list.append(item);
            });
            card.append(head, list);
            resultEl.append(card);
        });
        fit();
    };


    const generate = () => {
        const names = currentNames();
        if (names.length === 0) {
            lastGroups = [];
            lastNames = [];
            share();
            resultEl.textContent = '';
            const note = document.createElement('p');
            note.className = 'text-muted';
            note.textContent = strings.groupgen_nonames;
            resultEl.append(note);
            announce(strings.groupgen_nonames);
            return;
        }
        const mode = root.querySelector('input[type="radio"]:checked').value;
        lastGroups = partition(names, mode, parseInt(amountEl.value, 10));
        lastNames = lastGroups.map((members, i) => fill(strings.groupgen_group, i + 1));
        // The button first: the groups are fitted to the room that is left under it.
        toggleButton.hidden = false;
        render();
        share();
        announce(fill(strings.groupgen_generated, lastGroups.length));
    };

    const copy = async() => {
        const text = lastGroups
            .map((members, i) => lastNames[i] + '\n' + members.join('\n'))
            .join('\n\n');
        try {
            await navigator.clipboard.writeText(text);
            announce(strings.groupgen_copied);
        } catch (e) {
            announce(strings.groupgen_copyfailed);
        }
    };

    // Name format: the whole name, the first name or the last name. The list starts again from everyone ticked.
    const formatSelect = root.querySelector('[data-region="groupgen-nameformat"]');
    if (formatSelect) {
        formatSelect.value = format;
        formatSelect.addEventListener('change', () => {
            format = Object.prototype.hasOwnProperty.call(formats, formatSelect.value) ? formatSelect.value : format;
            saveSettings();
            reset();
        });
    }

    // Group chooser: tick several groups to limit who is split up.
    const filterBox = root.querySelector('[data-region="groupgen-filter"]');
    if (filterBox) {
        groups.forEach((g) => {
            const wrap = document.createElement('div');
            wrap.className = 'form-check';
            const box = document.createElement('input');
            box.type = 'checkbox';
            box.className = 'form-check-input';
            box.id = 'groupgen-group-' + g.id + '-' + Math.random().toString(36).slice(2, 8);
            box.checked = selected.has(g.id);
            box.addEventListener('change', () => {
                if (box.checked) {
                    selected.add(g.id);
                } else {
                    selected.delete(g.id);
                }
                saveSettings();
                reset();
            });
            const label = document.createElement('label');
            label.className = 'form-check-label';
            label.htmlFor = box.id;
            label.textContent = g.name + ' (' + g.count + ')';
            wrap.append(box, label);
            filterBox.append(wrap);
        });
        const setAll = (on) => {
            groups.forEach((g) => {
                if (on) {
                    selected.add(g.id);
                } else {
                    selected.delete(g.id);
                }
            });
            filterBox.querySelectorAll('input').forEach((b) => {
                b.checked = on;
            });
            saveSettings();
            reset();
        };
        root.querySelector('[data-action="groupgen-all"]').addEventListener('click', () => setAll(true));
        root.querySelector('[data-action="groupgen-none"]').addEventListener('click', () => setAll(false));
    }

    toggleButton.addEventListener('click', () => setNamesHidden(!sideEl.hidden));
    textarea.addEventListener('input', updateCount);
    root.querySelector('[data-action="groupgen-generate"]').addEventListener('click', generate);
    root.querySelector('[data-action="groupgen-copy"]').addEventListener('click', copy);
    root.querySelector('[data-action="groupgen-reset"]').addEventListener('click', reset);
    reset();

    // Fit the groups again when the screen changes: full screen on or off, a window resize, or the tab being shown.
    fullfit.keepFitted(resultEl, fit);
};
