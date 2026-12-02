<?php
/**
 * Phase 3D: this partial no longer prints a tab row. It only tells the layout that the page belongs to the admin portals,
 * so the layout wraps the page in the shell with the left sidebar (see layout.php and portal/_sidebar.php).
 * @var string $active  (kept for old callers; the sidebar finds the active item from the address)
 */
\App\Core\View::$shell = ['actor' => $actor ?? [], 'active' => $active ?? ''];
