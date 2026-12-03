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
 * The sequence timer: a countdown made of segments, such as three speakers of two minutes each and a break to change
 * groups. Each segment has a label, a colour and a sound for its end. The segments are kept in the browser, per
 * activity, and nothing is sent to the server.
 *
 * The idea comes from the Fancy Timer plugin (mod_fancytimer, by Adam Jenkins, GNU GPL v3 or later); this module is
 * written for this plugin. Time is taken from performance.now() and a segment stores the moment it ends, so the display
 * cannot drift however often it is drawn.
 *
 * @module     mod_classroomtoolbox/sequence
 * @copyright  2026 Bill <wrwjpn@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {readableText} from 'mod_classroomtoolbox/colour';
import * as sound from 'mod_classroomtoolbox/sound';
import * as store from 'mod_classroomtoolbox/store';

const MAX_SEGMENTS = 12;
const MAX_SECONDS = 5999;
const MAX_LABEL = 60;
const ADD_SECONDS = 30;
const BACK_MS = 3000;
const FLASH_MS = 1000;
const WARNINGS = [0, 3, 5, 10];

/** @type {Object<string, string>} The tints a segment can have. All are light, except navy, so the text colour follows. */
const TINTS = {
    blue: '#cfe2ff', purple: '#e2d9f3', yellow: '#fff3cd', green: '#d1e7dd', orange: '#ffe5d0',
    pink: '#f7d6e6', teal: '#d2f4ea', grey: '#e9ecef', navy: '#0b2545',
};

/** @type {string[]} The sounds that can end a segment. */
const SOUNDS = ['none', ...sound.SEQUENCE_KINDS];

/**
 * Format milliseconds as m:ss, or h:mm:ss from one hour, rounding up so 0:00 shows only at the very end.
 *
 * @param {number} ms Time.
 * @returns {string}
 */
const format = (ms) => {
    const total = Math.max(0, Math.ceil(ms / 1000));
    const h = Math.floor(total / 3600);
    const m = Math.floor((total % 3600) / 60);
    const ss = String(total % 60).padStart(2, '0');
    return h ? h + ':' + String(m).padStart(2, '0') + ':' + ss : m + ':' + ss;
};

/**
 * Put a value into a raw Moodle string ({$a} or {$a->name}).
 *
 * @param {string} text The string.
 * @param {*} value A value, or an object for {$a->name}.
 * @returns {string}
 */
const fill = (text, value) => {
    if (value !== null && typeof value === 'object') {
        return text.replace(/\{\$a->(\w+)\}/g, (match, name) => (name in value ? String(value[name]) : match));
    }
    return text.replace('{$a}', () => String(value));
};

/**
 * Check one stored segment.
 *
 * @param {*} raw What was stored.
 * @returns {Object|null} A good segment, or null when it is not usable.
 */
const cleanSegment = (raw) => {
    if (!raw || typeof raw !== 'object') {
        return null;
    }
    const seconds = Math.round(Number(raw.seconds));
    return {
        label: String(raw.label === undefined || raw.label === null ? '' : raw.label).slice(0, MAX_LABEL),
        seconds: Math.max(1, Math.min(MAX_SECONDS, Number.isFinite(seconds) ? seconds : 60)),
        colour: Object.prototype.hasOwnProperty.call(TINTS, raw.colour) ? raw.colour : 'blue',
        sound: SOUNDS.includes(raw.sound) ? raw.sound : 'none',
    };
};

/**
 * Initialise the sequence timer.
 */
export const init = () => {
    const root = document.querySelector('[data-region="sequence"]');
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
    const el = (region) => root.querySelector('[data-region="' + region + '"]');
    const act = (action) => root.querySelector('[data-action="' + action + '"]');
    const stage = el('seq-stage');
    const labelEl = el('seq-label');
    const positionEl = el('seq-position');
    const countdownEl = el('seq-countdown');
    const statusEl = el('seq-status');
    const barEl = el('seq-bar');
    const barFill = el('seq-barfill');
    const cycleEl = el('seq-cyclelength');
    const orderEl = el('seq-order');
    const announceEl = el('seq-announce');
    const controlsEl = el('seq-controls');
    const rowsEl = el('seq-rows');
    const fieldsEl = el('seq-fields');
    const lockedEl = el('seq-locked');
    const toggleButton = act('seq-toggle');
    const showButton = act('seq-show');
    const addSegmentButton = act('seq-addsegment');
    const repeatBox = act('seq-repeat');
    const warningSelect = act('seq-warning');

    // The ready-made sequences.
    const person = (n) => fill(strings.templatelabel_person, n);
    const TEMPLATES = {
        threeperson: {loop: true, segments: [
            {label: person(1), seconds: 120, colour: 'blue', sound: 'softchime'},
            {label: person(2), seconds: 120, colour: 'purple', sound: 'softchime'},
            {label: person(3), seconds: 120, colour: 'yellow', sound: 'softchime'},
            {label: strings.templatelabel_changegroups, seconds: 30, colour: 'green', sound: 'bell'},
        ]},
        pairs: {loop: true, segments: [
            {label: person(1), seconds: 180, colour: 'blue', sound: 'softchime'},
            {label: person(2), seconds: 180, colour: 'orange', sound: 'softchime'},
            {label: strings.templatelabel_changepartners, seconds: 30, colour: 'green', sound: 'bell'},
        ]},
        thinkpairshare: {loop: false, segments: [
            {label: strings.templatelabel_think, seconds: 60, colour: 'teal', sound: 'softchime'},
            {label: strings.templatelabel_pair, seconds: 120, colour: 'purple', sound: 'softchime'},
            {label: strings.templatelabel_share, seconds: 120, colour: 'yellow', sound: 'bell'},
        ]},
        single: {loop: false, segments: [
            {label: strings.templatelabel_timeleft, seconds: 300, colour: 'blue', sound: 'gong'},
        ]},
    };

    // The saved sequence, or the three-person talk the first time.
    const saved = store.load('sequence');
    let segments;
    let loop;
    if (Array.isArray(saved.segments)) {
        segments = saved.segments.slice(0, MAX_SEGMENTS).map(cleanSegment).filter(Boolean);
        loop = saved.loop === true;
    } else {
        segments = TEMPLATES.threeperson.segments.map(cleanSegment);
        loop = TEMPLATES.threeperson.loop;
    }
    let warning = WARNINGS.includes(saved.warning) ? saved.warning : 0;

    const save = () => {
        store.save('sequence', {segments, loop, warning});
    };

    // The state of the countdown. A running segment keeps the moment it ends; a paused one keeps the time left.
    const state = {status: 'idle', index: 0, endAt: 0, remainingMs: 0, durationMs: 0, cued: 0};
    let loopHandle = null;
    let flashTimer = null;
    let wakeLock = null;

    const segmentMs = (index) => (segments[index] ? segments[index].seconds * 1000 : 0);
    const remaining = () => (state.status === 'running'
        ? Math.max(0, state.endAt - performance.now()) : Math.max(0, state.remainingMs));

    const announce = (text) => {
        announceEl.textContent = '';
        window.setTimeout(() => {
            announceEl.textContent = text;
        }, 50);
    };

    // Keep the screen awake while the timer runs, where the browser allows it.
    const updateWakeLock = async() => {
        try {
            if (state.status === 'running' && !wakeLock && navigator.wakeLock) {
                wakeLock = await navigator.wakeLock.request('screen');
                wakeLock.addEventListener('release', () => {
                    wakeLock = null;
                });
            } else if (state.status !== 'running' && wakeLock) {
                await wakeLock.release();
                wakeLock = null;
            }
        } catch (e) {
            wakeLock = null;
        }
    };

    const flash = () => {
        stage.classList.remove('mod_classroomtoolbox-seq-flash');
        void stage.offsetWidth;
        stage.classList.add('mod_classroomtoolbox-seq-flash');
        window.clearTimeout(flashTimer);
        flashTimer = window.setTimeout(() => stage.classList.remove('mod_classroomtoolbox-seq-flash'), FLASH_MS);
    };

    const cycleMs = () => segments.reduce((sum, s) => sum + s.seconds * 1000, 0);

    // The label of a segment as shown: what was typed, or "Segment n".
    const labelOf = (index) => (segments[index] && segments[index].label.trim()
        ? segments[index].label.trim() : fill(strings.unnamed, index + 1));

    const renderOrder = () => {
        orderEl.textContent = '';
        segments.forEach((segment, index) => {
            const item = document.createElement('li');
            item.dataset.position = String(index + 1);
            item.textContent = labelOf(index) + ' ' + format(segment.seconds * 1000);
            item.style.backgroundColor = TINTS[segment.colour];
            item.style.color = readableText(TINTS[segment.colour]);
            orderEl.append(item);
        });
        cycleEl.textContent = fill(strings.cyclelength, format(cycleMs()));
    };

    const renderTime = () => {
        const left = remaining();
        countdownEl.textContent = segments.length ? format(left) : '';
        let percent = 0;
        if (segments.length) {
            let done = 0;
            for (let i = 0; i < state.index; i++) {
                done += segmentMs(i);
            }
            const total = cycleMs() + (state.durationMs - segmentMs(state.index));
            done += state.durationMs - left;
            percent = state.status === 'finished' ? 100 : Math.max(0, Math.min(100, done / total * 100));
        }
        barFill.style.width = percent + '%';
        barEl.setAttribute('aria-valuenow', String(Math.round(percent)));
    };

    // Show the current segment: label, colours, position and the running order.
    const renderSegment = () => {
        const segment = segments[state.index];
        if (!segment) {
            labelEl.textContent = strings.nosegments;
            positionEl.textContent = '';
            stage.style.backgroundColor = '';
            stage.style.color = '';
            return;
        }
        const tint = TINTS[segment.colour];
        labelEl.textContent = labelOf(state.index);
        positionEl.textContent = fill(strings.position, {index: state.index + 1, count: segments.length});
        stage.style.backgroundColor = tint;
        stage.style.color = readableText(tint);
        orderEl.querySelectorAll('[data-position]').forEach((item) => {
            const current = parseInt(item.dataset.position, 10) === state.index + 1;
            item.classList.toggle('mod_classroomtoolbox-seq-current', current);
            if (current) {
                item.setAttribute('aria-current', 'step');
            } else {
                item.removeAttribute('aria-current');
            }
        });
    };

    const renderControls = () => {
        const has = segments.length > 0;
        const status = state.status;
        toggleButton.textContent = status === 'running' ? strings.pause : (status === 'paused' ? strings.resume : strings.start);
        toggleButton.classList.toggle('btn-primary', status !== 'running');
        toggleButton.classList.toggle('btn-secondary', status === 'running');
        toggleButton.disabled = !has;
        ['seq-back', 'seq-skip', 'seq-add30'].forEach((name) => {
            act(name).disabled = !has || (status === 'finished' && name !== 'seq-back');
        });
        act('seq-reset').disabled = !has || (status === 'idle' && state.index === 0);
        statusEl.textContent = status === 'paused' ? strings.statuspaused : (status === 'finished' ? strings.statusfinished : '');
        // The segments can only be changed from the start, so a change cannot disturb a countdown.
        const locked = status !== 'idle';
        fieldsEl.disabled = locked;
        lockedEl.hidden = !locked;
        stage.dataset.status = status;
    };

    const changed = () => {
        renderControls();
        renderTime();
        if (state.status === 'running' && !loopHandle) {
            loopHandle = window.setInterval(() => {
                tick();
                renderTime();
            }, 100);
        } else if (state.status !== 'running' && loopHandle) {
            window.clearInterval(loopHandle);
            loopHandle = null;
        }
        updateWakeLock();
    };

    // Point at a segment with its full time. carryEnd is the end of the segment before, for an automatic changeover.
    const setIndex = (index, carryEnd) => {
        state.index = index;
        state.durationMs = segmentMs(index);
        state.cued = 0;
        if (state.status === 'running') {
            state.endAt = (carryEnd === false ? performance.now() : carryEnd) + state.durationMs;
        } else {
            state.remainingMs = state.durationMs;
        }
    };

    const showSegment = (changeover) => {
        renderSegment();
        if (changeover) {
            flash();
            announce(fill(strings.announcechangeover, {
                label: labelOf(state.index), index: state.index + 1, count: segments.length,
            }));
        }
    };

    const playEnd = (segment) => {
        if (segment && segment.sound !== 'none') {
            sound.play(segment.sound);
        }
    };

    const finish = (withSound) => {
        const ended = segments[state.index];
        state.status = 'finished';
        state.remainingMs = 0;
        renderSegment();
        if (withSound) {
            playEnd(ended);
        }
        flash();
        announce(strings.announcefinished);
        changed();
    };

    // Warn in the last seconds of a segment with a tick each second (not in a segment as short as the warning).
    const warn = (left) => {
        const second = Math.ceil(left / 1000);
        if (!warning || second > warning || second === state.cued || second * 1000 >= state.durationMs) {
            return;
        }
        state.cued = second;
        sound.tick();
    };

    const tick = () => {
        if (state.status !== 'running' || !segments.length) {
            return;
        }
        const now = performance.now();
        if (state.endAt > now) {
            warn(state.endAt - now);
            return;
        }
        // One or more segments ended (several if the page slept): continue from each end time, not from now.
        let ended = null;
        let guard = 0;
        while (state.status === 'running' && state.endAt <= now && guard++ < 1000) {
            ended = segments[state.index];
            let index = state.index + 1;
            if (index >= segments.length) {
                if (!loop) {
                    finish(true);
                    return;
                }
                index = 0;
            }
            setIndex(index, state.endAt);
        }
        playEnd(ended);
        showSegment(true);
        changed();
    };

    const start = () => {
        if (!segments.length || state.status === 'running') {
            return;
        }
        sound.prepare();
        if (state.status === 'paused') {
            state.status = 'running';
            state.endAt = performance.now() + state.remainingMs;
            announce(strings.announceresumed);
        } else {
            if (state.status === 'finished') {
                setIndex(0, false);
                showSegment(false);
            }
            state.status = 'running';
            state.endAt = performance.now() + state.remainingMs;
            announce(strings.announcestarted);
        }
        changed();
    };

    const pause = () => {
        if (state.status !== 'running') {
            return;
        }
        state.remainingMs = remaining();
        state.status = 'paused';
        announce(strings.announcepaused);
        changed();
    };

    const toggle = () => (state.status === 'running' ? pause() : start());

    const next = () => {
        if (!segments.length || state.status === 'finished') {
            return;
        }
        let index = state.index + 1;
        if (index >= segments.length) {
            if (!loop) {
                finish(false);
                return;
            }
            index = 0;
        }
        setIndex(index, false);
        showSegment(true);
        changed();
    };

    // Back: restart the segment, or go to the one before when it has only just begun.
    const back = () => {
        if (!segments.length) {
            return;
        }
        let index = state.index;
        if (state.status === 'finished') {
            state.status = 'paused';
            index = segments.length - 1;
        } else if (state.durationMs - remaining() <= BACK_MS && index > 0) {
            index--;
        }
        setIndex(index, false);
        showSegment(true);
        changed();
    };

    const reset = () => {
        state.status = 'idle';
        setIndex(0, false);
        showSegment(false);
        announce(strings.announcereset);
        changed();
    };

    const addTime = () => {
        if (!segments.length || state.status === 'finished') {
            return;
        }
        const ms = ADD_SECONDS * 1000;
        if (state.status === 'running') {
            state.endAt += ms;
        } else {
            state.remainingMs += ms;
        }
        state.durationMs += ms;
        state.cued = 0;
        announce(strings.addedtime);
        changed();
    };

    // Jump to a point in the whole sequence by clicking the bar.
    const seek = (fraction) => {
        if (!segments.length) {
            return;
        }
        let target = Math.max(0, Math.min(0.9999, fraction)) * cycleMs();
        let index = 0;
        while (index < segments.length - 1 && target >= segmentMs(index)) {
            target -= segmentMs(index);
            index++;
        }
        if (state.status === 'finished') {
            state.status = 'paused';
        }
        setIndex(index, false);
        const left = segmentMs(index) - target;
        if (state.status === 'running') {
            state.endAt = performance.now() + left;
        } else {
            state.remainingMs = left;
        }
        showSegment(true);
        changed();
    };

    // The editor: one row for each segment.
    const buildRows = (focus) => {
        rowsEl.textContent = '';
        segments.forEach((segment, index) => {
            const n = index + 1;
            const suffix = ' (' + fill(strings.segmentn, n) + ')';
            const row = document.createElement('div');
            row.className = 'mod_classroomtoolbox-seq-row';
            row.dataset.region = 'seq-row';

            const field = (text, control, id) => {
                const wrap = document.createElement('div');
                const label = document.createElement('label');
                label.className = 'form-label small mb-0';
                label.htmlFor = id;
                label.append(text);
                const hidden = document.createElement('span');
                hidden.className = 'visually-hidden';
                hidden.textContent = suffix;
                label.append(hidden);
                control.id = id;
                wrap.append(label, control);
                return wrap;
            };
            const uid = 'seq-' + n + '-' + Math.random().toString(36).slice(2, 8);
            const input = (type, value) => {
                const control = document.createElement('input');
                control.type = type;
                control.className = 'form-control form-control-sm';
                control.value = value;
                return control;
            };
            const select = (options, value) => {
                const control = document.createElement('select');
                control.className = 'form-select form-select-sm';
                Object.keys(options).forEach((id) => {
                    const option = document.createElement('option');
                    option.value = id;
                    option.textContent = options[id];
                    control.append(option);
                });
                control.value = value;
                return control;
            };

            const label = input('text', segment.label);
            label.maxLength = MAX_LABEL;
            const minutes = input('number', String(Math.floor(segment.seconds / 60)));
            minutes.min = '0';
            minutes.max = String(Math.floor(MAX_SECONDS / 60));
            const seconds = input('number', String(segment.seconds % 60));
            seconds.min = '0';
            seconds.max = '59';
            const colour = select(config.colours, segment.colour);
            const ending = select(config.sounds, segment.sound);

            const update = () => {
                const total = (parseInt(minutes.value, 10) || 0) * 60 + (parseInt(seconds.value, 10) || 0);
                segment.label = label.value.slice(0, MAX_LABEL);
                segment.seconds = Math.max(1, Math.min(MAX_SECONDS, total));
                segment.colour = colour.value;
                segment.sound = ending.value;
                save();
                renderOrder();
                setIndex(state.index, false);
                renderSegment();
                renderTime();
            };
            [label, minutes, seconds, colour, ending].forEach((control) => control.addEventListener('input', update));
            // Show the time as typed after it has been put right (for example 90 seconds becomes 1 min 30 s).
            [minutes, seconds].forEach((control) => control.addEventListener('change', () => {
                minutes.value = String(Math.floor(segment.seconds / 60));
                seconds.value = String(segment.seconds % 60);
            }));

            const number = document.createElement('span');
            number.className = 'mod_classroomtoolbox-seq-num';
            number.textContent = String(n);
            number.setAttribute('aria-hidden', 'true');

            const button = (text, name, className, handler) => {
                const control = document.createElement('button');
                control.type = 'button';
                control.className = 'btn btn-sm ' + className;
                control.textContent = text;
                control.setAttribute('aria-label', fill(name, n));
                control.addEventListener('click', handler);
                return control;
            };
            const tryButton = button('▶', strings.trysound, 'btn-outline-secondary', () => {
                sound.prepare();
                sound.play(ending.value, true);
            });
            tryButton.dataset.action = 'seq-try';
            const up = button('↑', strings.up, 'btn-outline-secondary', () => move(index, -1, 'up'));
            const down = button('↓', strings.down, 'btn-outline-secondary', () => move(index, 1, 'down'));
            const remove = button('×', strings.remove, 'btn-outline-danger', () => {
                segments.splice(index, 1);
                edited();
                buildRows();
                addSegmentButton.focus();
            });
            up.dataset.action = 'seq-up';
            down.dataset.action = 'seq-down';
            remove.dataset.action = 'seq-remove';
            up.disabled = index === 0;
            down.disabled = index === segments.length - 1;

            const tools = document.createElement('div');
            tools.className = 'd-flex gap-1 align-items-end';
            tools.append(tryButton, up, down, remove);
            row.append(number, field(strings.f_label, label, uid + '-label'), field(strings.f_minutes, minutes, uid + '-min'),
                field(strings.f_seconds, seconds, uid + '-sec'), field(strings.f_colour, colour, uid + '-colour'),
                field(strings.f_sound, ending, uid + '-sound'), tools);
            rowsEl.append(row);
            if (focus && focus.index === index) {
                (row.querySelector('[data-action="seq-' + focus.name + '"]') || label).focus();
            }
        });
        addSegmentButton.disabled = segments.length >= MAX_SEGMENTS;
    };

    // After the segments changed: save, and start again from the first one.
    const edited = () => {
        save();
        state.status = 'idle';
        setIndex(0, false);
        renderOrder();
        showSegment(false);
        changed();
    };

    const move = (index, step, name) => {
        const to = index + step;
        if (to < 0 || to >= segments.length) {
            return;
        }
        [segments[index], segments[to]] = [segments[to], segments[index]];
        edited();
        buildRows({index: to, name});
    };

    addSegmentButton.addEventListener('click', () => {
        if (segments.length >= MAX_SEGMENTS) {
            return;
        }
        const last = segments[segments.length - 1];
        segments.push({label: '', seconds: last ? last.seconds : 120, colour: last ? last.colour : 'blue', sound: 'softchime'});
        edited();
        buildRows({index: segments.length - 1, name: 'label'});
    });

    // The templates.
    const templatesEl = el('seq-templates');
    Object.keys(TEMPLATES).forEach((id) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-outline-secondary btn-sm';
        button.dataset.action = 'seq-template';
        button.textContent = strings['template_' + id];
        button.addEventListener('click', () => {
            segments = TEMPLATES[id].segments.map(cleanSegment);
            loop = TEMPLATES[id].loop;
            repeatBox.checked = loop;
            edited();
            buildRows();
        });
        templatesEl.append(button);
    });

    repeatBox.checked = loop;
    repeatBox.addEventListener('change', () => {
        loop = repeatBox.checked;
        save();
    });
    WARNINGS.forEach((value) => {
        const option = document.createElement('option');
        option.value = String(value);
        option.textContent = value ? fill(strings.warning_n, value) : strings.warning_off;
        warningSelect.append(option);
    });
    warningSelect.value = String(warning);
    warningSelect.addEventListener('change', () => {
        warning = parseInt(warningSelect.value, 10) || 0;
        save();
    });

    // The controls.
    toggleButton.addEventListener('click', toggle);
    act('seq-back').addEventListener('click', back);
    act('seq-skip').addEventListener('click', next);
    act('seq-reset').addEventListener('click', reset);
    act('seq-add30').addEventListener('click', addTime);
    const soundSwitch = act('seq-sound');
    soundSwitch.checked = sound.isEnabled();
    soundSwitch.addEventListener('change', () => sound.setEnabled(soundSwitch.checked));
    barEl.addEventListener('click', (e) => {
        const box = barEl.getBoundingClientRect();
        if (box.width > 0) {
            seek((e.clientX - box.left) / box.width);
        }
    });

    const setControlsHidden = (hide) => {
        controlsEl.hidden = hide;
        showButton.hidden = !hide;
        (hide ? showButton : toggleButton).focus();
    };
    act('seq-hide').addEventListener('click', () => setControlsHidden(true));
    showButton.addEventListener('click', () => setControlsHidden(false));

    // Keys, while this tool is showing and the focus is not in a field or on a button: space starts and pauses, the arrows
    // go back and skip, R resets, + adds 30 seconds and H hides or shows the controls.
    document.addEventListener('keydown', (e) => {
        const panel = root.closest('[data-region="tool-panel"]');
        const target = e.target;
        if ((panel && panel.hidden) || e.altKey || e.ctrlKey || e.metaKey
                || (target && target.closest && target.closest('input, select, textarea, button, a, [role="tab"]'))) {
            return;
        }
        const actions = {
            ' ': toggle, ArrowRight: next, ArrowLeft: back, r: reset, R: reset, '+': addTime,
            h: () => setControlsHidden(!controlsEl.hidden), H: () => setControlsHidden(!controlsEl.hidden),
        };
        if (actions[e.key]) {
            e.preventDefault();
            actions[e.key]();
        }
    });

    renderOrder();
    setIndex(0, false);
    renderSegment();
    buildRows();
    changed();
};
