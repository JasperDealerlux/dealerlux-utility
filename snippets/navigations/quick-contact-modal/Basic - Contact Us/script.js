/**
 * ==========================================================================
 * START : NAVIGATION - QUICK CONTACT MODAL
 * ==========================================================================
 *
 * Manages the quick contact modal integrated into the navigation.
 *
 * Features:
 * - Native HTML Dialog API.
 * - Open modal from the navigation.
 * - Close modal using the close button.
 * - Close modal when clicking the backdrop.
 * - Native Escape key dismissal.
 * - Native keyboard focus management.
 * - Support multiple modal instances.
 * - Support dynamically rendered navigation.
 *
 * ==========================================================================
 */
(() => {
    'use strict';

    /**
     * Component selectors.
     *
     * @type {Object<string, string>}
     */
    const SELECTORS = Object.freeze({
        TOGGLE: '.sss-nav-contact__toggle',
        DIALOG: '.sss-nav-contact__dialog',
        CLOSE: '.sss-nav-contact__close',
    });

    /**
     * Retrieve the dialog associated with a navigation toggle.
     *
     * @param {HTMLElement} toggle Navigation toggle.
     * @returns {HTMLDialogElement|null}
     */
    const getDialog = (toggle) => {

        const dialogId = toggle.getAttribute('aria-controls');

        if (!dialogId) {
            return null;
        }

        const dialog = document.getElementById(dialogId);

        return dialog instanceof HTMLDialogElement
            ? dialog
            : null;

    };

    /**
     * Open the contact modal.
     *
     * Move the dialog into the document body to prevent
     * interference from navigation containers, overflow rules,
     * and collapsed mobile navigation.
     *
     * @param {HTMLElement} toggle Navigation toggle.
     * @returns {void}
     */
    const openDialog = (toggle) => {

        const dialog = getDialog(toggle);

        if (!dialog || dialog.open) {
            return;
        }

        // Isolate the dialog from the navigation structure.
        if (dialog.parentElement !== document.body) {
            document.body.appendChild(dialog);
        }

        // Ensure focus can return to the navigation toggle.
        toggle.focus();

        // Open using the native modal dialog API.
        dialog.showModal();

    };

    /**
     * Close the specified contact modal.
     *
     * @param {HTMLDialogElement} dialog Contact dialog.
     * @returns {void}
     */
    const closeDialog = (dialog) => {

        if (!(dialog instanceof HTMLDialogElement)) {
            return;
        }

        if (!dialog.open) {
            return;
        }

        dialog.close();

    };

    /**
     * Handle delegated document click events.
     *
     * Supports opening the modal, closing through its
     * close button, and dismissal through the backdrop.
     *
     * @param {MouseEvent} event Document click event.
     * @returns {void}
     */
    const handleClick = (event) => {

        const target = event.target;

        if (!(target instanceof Element)) {
            return;
        }

        // Open the contact modal.
        const toggle = target.closest(SELECTORS.TOGGLE);

        if (toggle) {
            event.preventDefault();

            openDialog(toggle);

            return;
        }

        // Close the modal using the close button.
        const closeButton = target.closest(SELECTORS.CLOSE);

        if (closeButton) {

            const dialog = closeButton.closest(SELECTORS.DIALOG);

            closeDialog(dialog);

            return;

        }

        // Close when clicking the modal backdrop.
        if (target.matches(SELECTORS.DIALOG)) {
            closeDialog(target);
        }

    };

    /**
     * Initialize component event listeners.
     *
     * Document-level event delegation supports dynamically
     * generated navigation elements without reinitialization.
     *
     * @returns {void}
     */
    const init = () => {

        document.addEventListener('click', handleClick);

    };

    // Initialize the navigation contact modal.
    init();

})();
/**
 * ==========================================================================
 * END : NAVIGATION - QUICK CONTACT MODAL
 * ==========================================================================
 */



/**
 * ==========================================================================
 * START : NAVIGATION SUBMENU VIEWPORT OVERFLOW
 * ==========================================================================
 *
 * Dynamically prevents dropdown menus and nested submenus from
 * overflowing the browser viewport.
 *
 * Features:
 * - Automatic submenu opening direction detection.
 * - Consistent opening direction across nested submenu levels.
 * - Configurable desktop breakpoint and viewport spacing.
 * - Event delegation for hover and keyboard navigation.
 * - Selective submenu recalculation.
 * - RequestAnimationFrame-based execution.
 * - Automatic viewport adjustment and mobile cleanup.
 * - No manual WordPress menu configuration required.
 */
(() => {

    'use strict';

    class NavigationSubmenuViewport {

        /**
         * Default configuration.
         */
        static DEFAULTS = Object.freeze({
            menuSelector: '#menu-main-menu',
            submenuSelector: '.dropdown-menu',
            nestedClass: 'submenu',
            opensLeftClass: 'opens-left',
            adjustedClass: 'viewport-adjusted',
            offsetProperty: '--submenu-offset-x',
            desktopBreakpoint: 1200,
            edgeGap: 15,
            tolerance: 0.5
        });

        /**
         * Initialize instance properties.
         *
         * @param {Object} options Custom configuration.
         */
        constructor(options = {}) {

            this.config = {
                ...NavigationSubmenuViewport.DEFAULTS,
                ...options
            };

            this.menu = document.querySelector(
                this.config.menuSelector
            );

            this.desktop = window.matchMedia(
                `(min-width: ${this.config.desktopBreakpoint}px)`
            );

            this.pendingSubmenus = new Set();
            this.adjustedSubmenus = new Set();

            this.frameId = null;
            this.refreshAll = false;
            this.initialized = false;

            // Bind event handlers.
            this.handleInteraction = this.handleInteraction.bind(this);
            this.handleResize = this.handleResize.bind(this);
            this.processQueue = this.processQueue.bind(this);

        }

        /**
         * Register event listeners.
         *
         * @returns {NavigationSubmenuViewport}
         */
        init() {

            if (!this.menu || this.initialized) {
                return this;
            }

            this.menu.addEventListener(
                'pointerover',
                this.handleInteraction
            );

            this.menu.addEventListener(
                'focusin',
                this.handleInteraction
            );

            window.addEventListener(
                'resize',
                this.handleResize,
                { passive: true }
            );

            this.desktop.addEventListener(
                'change',
                this.handleResize
            );

            this.initialized = true;

            this.handleResize();

            return this;

        }

        /**
         * Handle pointer and keyboard interactions.
         *
         * Only queue newly entered submenu branches to avoid
         * unnecessary DOM queries and layout recalculations.
         *
         * @param {Event} event
         */
        handleInteraction(event) {

            const target = event.target;

            if (
                !this.desktop.matches ||
                !(target instanceof Element)
            ) {
                return;
            }

            const relatedTarget = event.relatedTarget instanceof Node
                ? event.relatedTarget
                : null;

            let item = target.closest('li');

            while (item && this.menu.contains(item)) {

                // Ignore movement within an already entered branch.
                if (relatedTarget && item.contains(relatedTarget)) {
                    break;
                }

                const submenu = item.querySelector(
                    `:scope > ${this.config.submenuSelector}`
                );

                if (submenu) {
                    this.pendingSubmenus.add(submenu);
                }

                item = item.parentElement?.closest('li');

            }

            if (this.pendingSubmenus.size) {
                this.schedule();
            }

        }

        /**
         * Request a complete refresh when the viewport changes.
         */
        handleResize() {

            this.refreshAll = true;

            this.schedule();

        }

        /**
         * Schedule a single recalculation per animation frame.
         *
         * Prevents duplicate processing during rapid interactions.
         */
        schedule() {

            if (this.frameId !== null) {
                return;
            }

            this.frameId = window.requestAnimationFrame(
                this.processQueue
            );

        }

        /**
         * Process queued submenus.
         *
         * Parent dropdowns are processed before nested submenus
         * to ensure accurate viewport measurements.
         */
        processQueue() {

            this.frameId = null;

            const refreshAll = this.refreshAll;

            this.refreshAll = false;

            // Restore original positioning on mobile.
            if (!this.desktop.matches) {

                this.pendingSubmenus.clear();
                this.resetAll();

                return;

            }

            const submenus = refreshAll
                ? this.menu.querySelectorAll(
                    this.config.submenuSelector
                )
                : this.getOrderedQueue();

            this.pendingSubmenus.clear();

            const viewportWidth = document.documentElement.clientWidth;

            submenus.forEach(submenu => {

                if (this.menu.contains(submenu)) {
                    this.adjustSubmenu(submenu, viewportWidth);
                }

            });

        }

        /**
         * Sort queued submenus in DOM order.
         *
         * Ensures parent dropdowns are processed before their children.
         *
         * @returns {Element[]}
         */
        getOrderedQueue() {

            return [...this.pendingSubmenus].sort((a, b) => {

                if (a === b) {
                    return 0;
                }

                return (
                    a.compareDocumentPosition(b) &
                    Node.DOCUMENT_POSITION_FOLLOWING
                ) ? -1 : 1;

            });

        }

        /**
         * Determine whether a submenu can be repositioned.
         *
         * Excludes hidden submenus and non-absolute dropdowns,
         * including static sections inside mega menus.
         *
         * @param {Element} submenu
         * @returns {boolean}
         */
        isPositionable(submenu) {

            if (!submenu.getClientRects().length) {
                return false;
            }

            const styles = window.getComputedStyle(submenu);

            return (
                styles.position === 'absolute' &&
                styles.visibility !== 'hidden' &&
                styles.visibility !== 'collapse'
            );

        }

        /**
         * Retrieve the top-level dropdown associated with a submenu.
         *
         * Supports any number of nested submenu levels without
         * relying on hardcoded WordPress menu item IDs.
         *
         * @param {Element} submenu
         * @returns {Element|null}
         */
        getRootDropdown(submenu) {

            let element = submenu.parentElement;

            while (element && element !== this.menu) {

                if (element.parentElement === this.menu) {

                    return element.querySelector(
                        `:scope > ${this.config.submenuSelector}`
                    );

                }

                element = element.parentElement;

            }

            return null;

        }

        /**
         * Determine the preferred submenu opening direction.
         *
         * Uses the top-level dropdown's position to determine
         * which side of the viewport has more available space.
         *
         * All nested submenus within the same navigation branch
         * use this direction to prevent menus from folding back
         * over their ancestor dropdowns.
         *
         * @param {Element} submenu
         * @param {number} viewportWidth
         * @returns {boolean}
         */
        shouldOpenLeft(submenu, viewportWidth) {

            const rootDropdown = this.getRootDropdown(submenu);

            if (!rootDropdown) {
                return false;
            }

            const { edgeGap } = this.config;

            const rect = rootDropdown.getBoundingClientRect();

            const availableLeft = Math.max(
                0,
                rect.left - edgeGap
            );

            const availableRight = Math.max(
                0,
                viewportWidth - rect.right - edgeGap
            );

            return availableLeft > availableRight;

        }

        /**
         * Adjust an individual submenu.
         *
         * Nested submenus maintain a consistent opening direction
         * based on their top-level dropdown's available space.
         *
         * @param {Element} submenu
         * @param {number} viewportWidth
         */
        adjustSubmenu(submenu, viewportWidth) {

            const {
                nestedClass,
                opensLeftClass,
                tolerance
            } = this.config;

            // Remove previously applied automatic positioning.
            this.resetSubmenu(submenu);

            // Skip hidden or non-positionable submenus.
            if (!this.isPositionable(submenu)) {
                return;
            }

            // Apply a consistent direction to nested submenus.
            if (
                submenu.classList.contains(nestedClass) &&
                this.shouldOpenLeft(submenu, viewportWidth)
            ) {

                submenu.classList.add(opensLeftClass);

                this.adjustedSubmenus.add(submenu);

            }

            // Measure after applying the opening direction.
            const rect = submenu.getBoundingClientRect();

            // Calculate any remaining horizontal viewport overflow.
            const offset = this.calculateOffset(
                rect,
                viewportWidth
            );

            if (Math.abs(offset) > tolerance) {

                this.applyOffset(
                    submenu,
                    offset
                );

            }

        }

        /**
         * Calculate the required horizontal viewport correction.
         *
         * Maintains the configured spacing between the dropdown
         * and the viewport boundaries whenever possible.
         *
         * @param {DOMRect} rect
         * @param {number} viewportWidth
         * @returns {number}
         */
        calculateOffset(rect, viewportWidth) {

            const { edgeGap } = this.config;

            const leftBoundary = edgeGap;
            const rightBoundary = viewportWidth - edgeGap;

            return Math.max(
                leftBoundary - rect.left,
                Math.min(
                    0,
                    rightBoundary - rect.right
                )
            );

        }

        /**
         * Apply horizontal positioning correction.
         *
         * Uses a CSS custom property instead of overriding
         * the existing positioning styles directly.
         *
         * @param {Element} submenu
         * @param {number} offset
         */
        applyOffset(submenu, offset) {

            const {
                offsetProperty,
                adjustedClass
            } = this.config;

            submenu.style.setProperty(
                offsetProperty,
                `${offset}px`
            );

            submenu.classList.add(adjustedClass);

            this.adjustedSubmenus.add(submenu);

        }

        /**
         * Restore an individual submenu's original positioning.
         *
         * Only modifies elements previously adjusted by this class.
         *
         * @param {Element} submenu
         */
        resetSubmenu(submenu) {

            if (!this.adjustedSubmenus.delete(submenu)) {
                return;
            }

            const {
                opensLeftClass,
                adjustedClass,
                offsetProperty
            } = this.config;

            submenu.classList.remove(
                opensLeftClass,
                adjustedClass
            );

            submenu.style.removeProperty(offsetProperty);

        }

        /**
         * Restore all previously adjusted submenus.
         *
         * Used when switching to mobile navigation or destroying
         * the current instance.
         */
        resetAll() {

            this.adjustedSubmenus.forEach(submenu => {
                this.resetSubmenu(submenu);
            });

        }

        /**
         * Remove event listeners and restore original positioning.
         *
         * Prevents retained event listeners and pending animation
         * frame callbacks when the instance is no longer needed.
         */
        destroy() {

            if (!this.initialized) {
                return;
            }

            this.menu.removeEventListener(
                'pointerover',
                this.handleInteraction
            );

            this.menu.removeEventListener(
                'focusin',
                this.handleInteraction
            );

            window.removeEventListener(
                'resize',
                this.handleResize
            );

            this.desktop.removeEventListener(
                'change',
                this.handleResize
            );

            if (this.frameId !== null) {
                window.cancelAnimationFrame(this.frameId);
            }

            this.frameId = null;
            this.refreshAll = false;

            this.pendingSubmenus.clear();
            this.resetAll();

            this.initialized = false;

        }

    }

    /**
     * Initialize navigation viewport management.
     */
    const initialize = () => {

        new NavigationSubmenuViewport({
            menuSelector: '#menu-main-menu',
            desktopBreakpoint: 1200,
            edgeGap: 15
        }).init();

    };

    /**
     * Support both early and deferred script execution.
     */
    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initialize,
            { once: true }
        );

    } else {

        initialize();

    }

})();
/**
 * ==========================================================================
 * END : NAVIGATION SUBMENU VIEWPORT OVERFLOW
 * ==========================================================================
 */