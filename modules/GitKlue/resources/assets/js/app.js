/** @format */

/**
 * GitKlue front-end entry point.
 *
 * Interactions (commit tap, file action sheet, branch filter) are handled by
 * Alpine directives inline in the Blade templates, which keeps the payload tiny
 * on a phone. This file exists so the module has a Vite JS input and a home for
 * anything that outgrows an inline directive.
 */

document.addEventListener('DOMContentLoaded', () => {
    // Keep the newest commit in view when a graph first renders.
    document.querySelectorAll('[data-gitklue-graph]').forEach((element) => {
        element.scrollTop = 0
    })
})
