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
 * Full screen sizing shared by the tools that show a grid of cards.
 *
 * In full screen every card has to be visible without scrolling. The cards are laid out as a grid sized in em, and the
 * script sets the font size on the grid: as large as the screen allows, then smaller until the whole grid fits. A smaller
 * text also lets more columns fit, so the grid shrinks and grows with the number of cards and with the screen.
 *
 * @module     mod_classroomtoolbox/fullfit
 * @copyright  2026 Bill <wrwjpn@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Make a function that sizes the text of a grid so that the whole grid is visible on the screen in full screen.
 *
 * The function does nothing (and leaves the normal sizes) when the tool is not in full screen, its panel is hidden or
 * the grid has no cards.
 *
 * @param {HTMLElement} grid The grid element whose font size is set. Its parent holds the controls above it.
 * @param {Object} [limits] The font sizes to try, in pixels.
 * @param {number} [limits.min] The smallest size (default 8).
 * @param {number} [limits.max] The largest size (default 40).
 * @returns {Function} The function that fits the grid.
 */
export const fitter = (grid, limits = {}) => {
    const {min = 8} = limits;
    const toolbox = grid.closest('[data-region="toolbox"]');
    const panel = grid.closest('[data-region="tool-panel"]');
    return () => {
        grid.style.fontSize = '';
        // A larger text size chosen by the user (the page's base font size) raises the largest size to try.
        const base = parseFloat(getComputedStyle(document.documentElement).fontSize);
        const max = (limits.max === undefined ? 40 : limits.max) * (base > 16 ? base / 16 : 1);
        if (!toolbox || !panel || !toolbox.classList.contains('mod_classroomtoolbox-full') || panel.hidden
                || grid.children.length === 0) {
            return;
        }
        // While measuring there is no scrollbar: a scrollbar narrows the grid, puts it in fewer columns and makes it
        // taller, so a size that fits without one would then be judged too big.
        const overflow = toolbox.style.overflow;
        toolbox.style.overflow = 'hidden';
        const room = panel.clientHeight - (grid.parentElement.offsetHeight - grid.offsetHeight) - 4;
        let low = min;
        let high = max;
        while (high - low > 0.5) {
            const size = (low + high) / 2;
            grid.style.fontSize = size + 'px';
            // It fits when the grid is within the room, nothing sticks out to the side and nothing makes the tool scroll.
            if (grid.scrollHeight <= room && grid.scrollWidth <= grid.clientWidth + 1
                    && panel.scrollHeight <= panel.clientHeight + 1) {
                low = size;
            } else {
                high = size;
            }
        }
        grid.style.fontSize = low + 'px';
        toolbox.style.overflow = overflow;
    };
};

/**
 * Fit the grid again whenever the screen changes (full screen on or off, a window resize, the tab being shown) and,
 * when asked, whenever cards are added or removed.
 *
 * @param {HTMLElement} grid The grid element.
 * @param {Function} fit The function made by fitter().
 * @param {boolean} [watchCards] Also fit when the cards of the grid change.
 */
export const keepFitted = (grid, fit, watchCards = false) => {
    const panel = grid.closest('[data-region="tool-panel"]');
    let frame = 0;
    const later = () => {
        window.cancelAnimationFrame(frame);
        frame = window.requestAnimationFrame(fit);
    };
    if (panel && window.ResizeObserver) {
        new ResizeObserver(later).observe(panel);
    }
    if (watchCards && window.MutationObserver) {
        new MutationObserver(later).observe(grid, {childList: true});
    }
};
