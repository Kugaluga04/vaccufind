/*
 * pagination.js
 * Splits every long list into pages of 20 and adds   <  Page 1 of 4 (80 records)  >   under it.
 * Works on all lists of both consoles:
 *   - tables:  patient list, waiting list, vaccine list, search results, medical and essential worker lists
 *   - the Notifications Panel (a list of .notify_item blocks)
 * The lists are filled by AJAX, so a MutationObserver watches each list and re-builds the pages
 * every time new rows arrive. The page you were on is kept when the list refreshes (if it still exists).
 * To change the page size, change PAGE_SIZE below.
 */

var PAGE_SIZE = 20; // rows (or notifications) shown per page

// Sets up paging for one list.
//   container    = the element whose children are the items (a <tbody>, or the notifications <div>)
//   itemSelector = which children count as items ('tr' for tables, '.notify_item' for notifications)
//   placeAfter   = the element after which the page buttons are inserted (the <table>, or the container itself)
function setupPager(container, itemSelector, placeAfter) {
    var pager = document.createElement('div');
    pager.className = 'pager';
    pager.style.display = 'none';
    placeAfter.parentNode.insertBefore(pager, placeAfter.nextSibling);

    var currentPage = 1;

    // Shows only the items of the current page and redraws the buttons.
    function render() {
        var items = container.querySelectorAll(':scope > ' + itemSelector);
        var total = items.length;
        var pages = Math.max(1, Math.ceil(total / PAGE_SIZE));
        if (currentPage > pages) { currentPage = pages; }   // list got shorter: go to the last page

        for (var i = 0; i < total; i++) {
            var onThisPage = (i >= (currentPage - 1) * PAGE_SIZE && i < currentPage * PAGE_SIZE);
            items[i].style.display = onThisPage ? '' : 'none';
        }

        // No buttons needed when everything fits on one page.
        if (total <= PAGE_SIZE) { pager.style.display = 'none'; pager.innerHTML = ''; return; }

        var first = (currentPage - 1) * PAGE_SIZE + 1;
        var last = Math.min(total, currentPage * PAGE_SIZE);
        pager.style.display = 'flex';   // flex keeps the buttons and text centred (see .pager in custom-css-added.css)
        pager.innerHTML =
            '<button type="button" class="pagerBtn" data-go="-1"' + (currentPage === 1 ? ' disabled' : '') + ' title="Previous page">&lt;</button>' +
            '<span class="pagerInfo">Page ' + currentPage + ' of ' + pages + ' (showing ' + first + '-' + last + ' of ' + total + ')</span>' +
            '<button type="button" class="pagerBtn" data-go="1"' + (currentPage === pages ? ' disabled' : '') + ' title="Next page">&gt;</button>';
    }

    // Clicks on < and > move one page.
    pager.addEventListener('click', function (event) {
        var go = event.target.getAttribute('data-go');
        if (go) {
            currentPage += parseInt(go, 10);
            render();
        }
    });

    // Rebuild the pages whenever the list is filled or refreshed.
    new MutationObserver(function () { render(); }).observe(container, { childList: true });
    render();
}

// When the page has loaded, set up every list.
document.addEventListener('DOMContentLoaded', function () {
    // Every table body inside a table with class "adminTables".
    var bodies = document.querySelectorAll('table.adminTables tbody');
    for (var i = 0; i < bodies.length; i++) {
        setupPager(bodies[i], 'tr', bodies[i].closest('table'));
    }
    // The notifications list (id differs between the two consoles).
    var notes = document.querySelectorAll('#notifications, #Snotifications');
    for (var j = 0; j < notes.length; j++) {
        setupPager(notes[j], '.notify_item', notes[j]);
    }
});
