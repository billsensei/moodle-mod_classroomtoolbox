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
 * Anonymous poll: the teacher types a question, students vote from a QR code, results show as numbers or a chart.
 *
 * @module     mod_classroomtoolbox/poll
 * @copyright  2026 Bill <wrwjpn@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';
import Pending from 'core/pending';
import * as store from 'mod_classroomtoolbox/store';
import {readableText} from 'mod_classroomtoolbox/colour';

const POLL_MS = 3000;
const MAX_POLL_MS = 30000;
const SVG = 'http://www.w3.org/2000/svg';
const VIEWS = ['numbers', 'bar', 'pie'];

const element = (tag, className = '', text = '') => {
    const el = document.createElement(tag);
    el.className = className;
    el.textContent = text;
    return el;
};

const letter = (index) => String.fromCharCode(65 + index);

/**
 * Whole-number percentage of each result.
 *
 * @param {number[]} results Votes per choice.
 * @returns {number[]}
 */
export const percentages = (results) => {
    const total = results.reduce((sum, votes) => sum + votes, 0);
    return results.map((votes) => total ? Math.round(votes * 100 / total) : 0);
};

/**
 * Initialise the poll.
 */
export const init = () => {
    const root = document.querySelector('[data-region="poll"]');
    if (!root) {
        return;
    }
    let config;
    try {
        config = JSON.parse(root.dataset.config);
    } catch (e) {
        return;
    }
    const strings = config.strings;
    const find = (region) => root.querySelector('[data-region="' + region + '"]');
    const form = find('poll-form');
    const panel = root.closest('[data-region="tool-panel"]');
    let state = config.state;
    let view = VIEWS.includes(store.load('poll').view) ? store.load('poll').view : 'bar';
    let timer = null;
    let delay = POLL_MS;
    let busy = false;

    const announce = (text) => {
        const live = find('poll-announce');
        live.textContent = '';
        window.setTimeout(() => {
            live.textContent = text;
        }, 50);
    };

    const colourAt = (index) => config.colors[index % config.colors.length];

    const colour = (el, index) => {
        el.style.backgroundColor = colourAt(index);
        el.style.color = readableText(colourAt(index));
    };

    // One line of text per choice, "A. Tea: 60% (votes: 3)", used as the words of every view.
    const describe = (index, percent) => strings.poll_choiceresult
        .replace('{$a->letter}', () => letter(index))
        .replace('{$a->choice}', () => state.choices[index])
        .replace('{$a->votes}', () => state.results[index])
        .replace('{$a->percent}', () => percent);

    const numbers = (percent) => {
        const list = element('ul', 'mod_classroomtoolbox-poll-numbers');
        state.results.forEach((votes, index) => {
            const item = element('li', 'mod_classroomtoolbox-poll-block');
            colour(item, index);
            const seen = element('span', 'mod_classroomtoolbox-poll-blockseen');
            seen.setAttribute('aria-hidden', 'true');
            seen.append(
                element('span', '', letter(index) + '. ' + state.choices[index]),
                element('span', 'mod_classroomtoolbox-poll-count', String(votes)),
                element('span', '', percent[index] + '%')
            );
            item.append(seen, element('span', 'visually-hidden', describe(index, percent[index])));
            list.append(item);
        });
        return list;
    };

    const bars = (percent) => {
        const list = element('ul', 'mod_classroomtoolbox-poll-bars');
        const most = Math.max(1, ...state.results);
        state.results.forEach((votes, index) => {
            const item = element('li');
            const track = element('div', 'mod_classroomtoolbox-poll-track');
            track.setAttribute('aria-hidden', 'true');
            const bar = element('div', 'mod_classroomtoolbox-poll-bar');
            colour(bar, index);
            bar.style.width = (votes * 100 / most) + '%';
            track.append(bar);
            item.append(element('div', 'mod_classroomtoolbox-poll-barlabel', describe(index, percent[index])), track);
            list.append(item);
        });
        return list;
    };

    const shape = (parent, tag, attributes) => {
        const el = document.createElementNS(SVG, tag);
        Object.entries(attributes).forEach(([name, value]) => el.setAttribute(name, value));
        parent.append(el);
        return el;
    };

    // Angles run clockwise from twelve o'clock.
    const point = (share, radius) => {
        const angle = share * 2 * Math.PI - Math.PI / 2;
        return [(radius * Math.cos(angle)).toFixed(3), (radius * Math.sin(angle)).toFixed(3)];
    };

    const drawPie = () => {
        const svg = document.createElementNS(SVG, 'svg');
        Object.entries({viewBox: '-102 -102 204 204', 'class': 'mod_classroomtoolbox-poll-pie', 'aria-hidden': 'true',
            focusable: 'false'}).forEach(([name, value]) => svg.setAttribute(name, value));
        const total = state.results.reduce((sum, votes) => sum + votes, 0);
        if (!total) {
            shape(svg, 'circle', {r: 100, fill: 'none', stroke: 'currentColor', 'stroke-width': 2});
            return svg;
        }
        const labels = [];
        let start = 0;
        state.results.forEach((votes, index) => {
            if (!votes) {
                return;
            }
            const fill = colourAt(index);
            const end = start + votes / total;
            if (votes === total) {
                shape(svg, 'circle', {r: 100, fill});
            } else {
                const large = end - start > 0.5 ? 1 : 0;
                const d = 'M 0 0 L ' + point(start, 100).join(' ') + ' A 100 100 0 ' + large + ' 1 '
                    + point(end, 100).join(' ') + ' Z';
                shape(svg, 'path', {d, fill, stroke: '#fff', 'stroke-width': 2});
            }
            const [x, y] = votes === total ? [0, 0] : point((start + end) / 2, 62);
            labels.push({x, y, index, fill});
            start = end;
        });
        // The letters go on last, so that no slice covers them.
        labels.forEach(({x, y, index, fill}) => {
            shape(svg, 'text', {x, y, fill: readableText(fill), 'text-anchor': 'middle', 'dominant-baseline': 'central',
                'font-size': 20, 'font-weight': 700}).textContent = letter(index);
        });
        return svg;
    };

    const pie = (percent) => {
        const wrap = element('div', 'mod_classroomtoolbox-poll-piewrap');
        const legend = element('ul', 'mod_classroomtoolbox-poll-legend');
        state.results.forEach((votes, index) => {
            const item = element('li');
            const swatch = element('span', 'mod_classroomtoolbox-poll-swatch', letter(index));
            swatch.setAttribute('aria-hidden', 'true');
            colour(swatch, index);
            item.append(swatch, element('span', '', describe(index, percent[index])));
            legend.append(item);
        });
        wrap.append(drawPie(), legend);
        return wrap;
    };

    const renderResults = () => {
        const draw = {numbers, bar: bars, pie}[view];
        find('poll-results').replaceChildren(draw(percentages(state.results)));
        root.querySelectorAll('[data-action="poll-view"]').forEach((button) => {
            const on = button.dataset.view === view;
            button.classList.toggle('active', on);
            button.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
    };

    const renderOpen = () => {
        find('poll-choices').replaceChildren(...state.choices.map((choice, index) => {
            const item = element('li', '', letter(index) + '. ' + choice);
            colour(item, index);
            return item;
        }));
        // Some servers cannot draw the code; then say so and leave the address to be typed.
        find('poll-qr').hidden = !state.qr;
        find('poll-noqr').hidden = !!state.qr;
        if (state.qr) {
            find('poll-qr').src = state.qr;
        }
        find('poll-url').href = state.url;
        find('poll-url').textContent = state.url;
    };

    const render = () => {
        find('poll-setup').hidden = state.status !== 'none';
        find('poll-live').hidden = state.status === 'none';
        find('poll-open').hidden = state.status !== 'open';
        find('poll-closed').hidden = state.status !== 'closed';
        find('poll-question').textContent = state.question;
        const total = strings.poll_total.replace('{$a}', () => state.total);
        find('poll-total').textContent = state.total ? total : strings.poll_waiting;
        find('poll-finaltotal').textContent = total;
        if (state.status === 'open') {
            renderOpen();
        } else if (state.status === 'closed') {
            renderResults();
        }
    };

    const update = (fresh) => {
        const was = state.status;
        // The server draws a different pattern for the same address each time. Keep the one on the screen, so that it
        // does not change while students are scanning it.
        if (fresh.url && fresh.url === state.url && state.qr) {
            fresh.qr = state.qr;
        }
        // Redraw only on a change, so that the page does not flicker or lose the reader's place.
        const changed = JSON.stringify(fresh) !== JSON.stringify(state);
        state = fresh;
        if (changed) {
            render();
        }
        if (was === 'open' && state.status === 'closed') {
            announce(strings.poll_closedannounce);
        }
    };

    const request = (methodname, args = {}) => Ajax.call([{methodname, args: {toolboxid: config.toolboxid, ...args}}])[0];

    // While the poll is open, ask how many votes have arrived. Not while the tool is out of sight.
    const schedule = () => {
        window.clearTimeout(timer);
        if (state.status === 'open') {
            timer = window.setTimeout(async() => {
                if (!busy && !document.hidden && !(panel && panel.hidden)) {
                    try {
                        const fresh = await request('mod_classroomtoolbox_get_poll');
                        // A button pressed while waiting has the newer answer.
                        if (!busy) {
                            update(fresh);
                        }
                        delay = POLL_MS;
                    } catch (error) {
                        // Try again, less and less often.
                        delay = Math.min(MAX_POLL_MS, delay * 2);
                    }
                }
                schedule();
            }, delay);
        }
    };

    const act = async(methodname, args) => {
        const pending = new Pending('mod_classroomtoolbox/poll:' + methodname);
        busy = true;
        try {
            update(await request(methodname, args));
        } catch (error) {
            Notification.exception(error);
        } finally {
            busy = false;
            schedule();
            pending.resolve();
        }
    };

    if (form) {
        const inputs = [...form.querySelectorAll('[data-region="poll-choice"]')];
        const question = find('poll-question-input');
        form.addEventListener('submit', async(e) => {
            e.preventDefault();
            const choices = inputs.map((input) => input.value.trim()).filter((value) => value !== '');
            if (question.value.trim() === '' || choices.length < 2) {
                Notification.alert('', strings.poll_needmore);
                return;
            }
            await act('mod_classroomtoolbox_start_poll', {question: question.value, choices});
            if (state.status === 'open') {
                form.reset();
            }
        });
    }

    root.addEventListener('click', async(e) => {
        const button = e.target.closest('[data-action]');
        if (!button) {
            return;
        }
        if (button.dataset.action === 'poll-close') {
            act('mod_classroomtoolbox_close_poll');
        } else if (button.dataset.action === 'poll-view') {
            view = button.dataset.view;
            store.save('poll', {view});
            renderResults();
        } else if (button.dataset.action === 'poll-new') {
            try {
                await Notification.saveCancelPromise(strings.poll_newtitle, strings.poll_newconfirm, strings.poll_newquestion);
            } catch (cancelled) {
                return;
            }
            act('mod_classroomtoolbox_delete_poll');
        }
    });

    render();
    schedule();
};
