# Kanban board design QA

The browser check used a local Filament panel with 14 sample tasks. The same records and panel frame appear on both sides. The updated demo opts into labels, identifiers, assignees, dates and status icons. A separate title-only board confirmed that applications can keep their existing data model.

## Before and after

![Original and updated boards rendered side by side in the same browser](images/compare.jpg)

The source for the left side is [the original board at cefd3f1](https://github.com/JoDeveloper/filament-kanban/tree/cefd3f1566d7ad222c56492368563909708eea44/resources/views) with its original `resources/dist/filament-kanban.css`. The local comparison page rendered `/original-board` and `/roadmap-board` together. The repository's [client](images/client-kanban.png) and [organizer](images/organizer-board.png) examples also informed the light and dark treatments.

Both frames use a 1440 × 1080 CSS pixel viewport. The browser scaled each to about 720 × 540 pixels in [the 1440 × 585 comparison](images/compare.jpg), including the 44 px caption strip above the panels. The same scaling applies to both sides. The standalone captures below use one output pixel per CSS pixel, an effective deviceScaleFactor of 1. No further density normalization was necessary.

**Full board.** The original fixed-width layout clipped the Done column at this width. The updated board fits all four columns in 1376 px with 16 px gaps. Each header shows a status name, icon and count. The four counts of 4, 4, 3 and 3 account for all 14 tasks. Search and the density switch share a row above the columns.

**First card.** Compare the top of Backlog on each side, then inspect the first card at approximately x 42–354 and y 278–404 in the full-size capture below. “Map the first-run setup journey” stays prominent at 15 px semibold. The optional Research label and WEB-124 sit above it. Maya Chen and Jan 12 share a quieter 12 px footer. A separate ellipsis button opens movement controls. Neutral column backgrounds, white cards and subtle shadows separate the groups. Filament supplies the typeface, theme colors and Heroicons.

## Browser captures

### English, light, comfortable density

The [1440 × 960 desktop capture](images/board.jpg) shows the unfiltered board. The wrapping title in the second column leaves room for both the assignee and date.

![Four columns, 14 cards, search and density controls](images/board.jpg)

### Arabic, dark, right to left

The [1440 × 960 dark capture](images/dark.jpg) shows translated controls and reversed column order. The sample records retain their English content.

![Arabic board controls and right-to-left column order in dark mode](images/dark.jpg)

### Phone search

At [390 × 844](images/mobile.jpg) the 358 px board shows a complete column and the edge of its neighbor. The search field keeps focus while the board scrolls to the matching column. The highlighted field contains `web-101`. Done shows one hit.

![Mobile search revealing WEB-101 in the Done column](images/mobile.jpg)

## Findings and retests

| Priority | Observed behavior | Change and verification |
| --- | --- | --- |
| P1 | The initial preview returned PHP deprecation text in a Livewire script response. Two console errors reported an unexpected opening angle bracket. | Corrected the preview's PHP configuration. The reloaded panel initialized normally. No new JavaScript errors or warnings appeared in the browser console during the final checks. |
| P1 | A Livewire update could reveal filtered cards after an edit. | Reapply the filter and counts when Livewire changes the cards. Saved an edited title and moved WEB-141 while filtered. The active query, visible cards, counts and compact setting stayed consistent. |
| P2 | A narrow board could show an empty column while its only search result was off screen. | Reveal the first matching column. Verified in both directions at 390 px. The phone capture shows the matching card with the input still focused. |
| P2 | A card moved through the dialog could leave the viewport and lose keyboard focus. | After the update, reveal the card and focus its move button. Used Enter to move WEB-141 from Backlog to Done and back at phone width. The card and focus followed both moves. |

## Additional checks

- Searched by assignee and identifier, checked zero results and cleared search. Switched between comfortable and compact density, including at 1200 × 800. Inspected title-only cards at 1280 × 720.
- Dragged “Define the shared color tokens” between columns with a pointer and back. Used Move up, reloaded to confirm ordering, then restored the original data. Saved and reloaded a title edit. Opened and cancelled the Arabic edit dialog.
- Verified that published JavaScript and CSS match the package build. Five JavaScript tests passed. Both the Filament 5 / Laravel 13 and Filament 4 / Laravel 12 suites passed 28 tests with 78 assertions each. The latter run preloaded Laravel's session handler in the test process to isolate a PHP 8.6 deprecation.
- Browser checks used the Filament 5 preview and responsive viewports. Physical-device touch dragging, Laravel 11 and hosted CI remain unverified.

No actionable P0, P1 or P2 findings remain in the tested flows.

final result: passed
