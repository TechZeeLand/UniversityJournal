<?php
// Session 13: announcement pop-ups, live search, moderator alerts. Edit together with lang/bn/phase2.php.
return [
  // live search
  'live.error' => 'Search is not available right now. Press Enter to search.',
  'set.h.live' => 'Live search (home page and Explore)',
  'set.live_search_enabled' => 'Live search', 'set.live_search_enabled.hint' => 'Results appear while typing: a list under the search box on the home page, and the article grid updating on Explore.',
  'set.live_min_chars' => 'Letters before searching (live search)', 'set.live_min_chars.hint' => 'The home page list starts after this many letters.',
  'set.live_results' => 'Results in the home page list', 'set.live_results.hint' => 'How many articles, authors and tags are shown (3 to 10 each group).',
  'set.h.ann' => 'Announcement pop-ups',
  'set.announcements_enabled' => 'Announcement pop-ups', 'set.announcements_enabled.hint' => 'Master switch. Moderators write the announcements under Announcements in their portal. Off = no pop-up is shown anywhere.',

  // bell: new kinds for staff
  'notif.ad_inquiry' => '{name} sent an advertising enquiry ({topic}).',
  'notif.comment_report' => 'A comment was reported ({reason}).',

  // announcements (moderator portal)
  'ann.title' => 'Announcements', 'ann.new' => 'New announcement', 'ann.edit' => 'Edit announcement',
  'ann.intro' => 'A pop-up for important news, shown to visitors for a short time. One pop-up is shown at a time (the newest that applies). Each person sees it once, unless you choose otherwise.',
  'ann.switched_off' => 'Announcement pop-ups are switched off in Tech portal > Settings > App and alerts, so nothing is shown now.',
  'ann.none' => 'No announcements yet.',
  'ann.col_title' => 'Announcement', 'ann.col_state' => 'Status and dates', 'ann.col_who' => 'Shown to',
  'ann.state_live' => 'Showing now', 'ann.state_scheduled' => 'Scheduled', 'ann.state_ended' => 'Ended', 'ann.state_paused' => 'Paused',
  'ann.tone_info' => 'Information', 'ann.tone_success' => 'Good news', 'ann.tone_warning' => 'Warning', 'ann.tone_urgent' => 'Urgent',
  'ann.aud_all' => 'Everyone', 'ann.aud_guests' => 'Visitors who are not signed in', 'ann.aud_members' => 'Signed-in people only',
  'ann.on_all' => 'On every public page', 'ann.on_home' => 'On the home page only',
  'ann.repeat_once' => 'Once per person', 'ann.repeat_session' => 'Once per visit', 'ann.repeat_always' => 'On every page load',
  'ann.preview' => 'Preview', 'ann.pause' => 'Pause', 'ann.resume' => 'Resume', 'ann.remove' => 'Delete', 'ann.confirm_remove' => 'Delete this announcement?',
  'ann.saved' => 'Announcement saved.', 'ann.removed' => 'Announcement deleted.',
  'ann.form_intro' => 'Write the message, choose how long it runs and who sees it. Use Preview in the list to see it exactly as visitors will.',
  'ann.h_message' => 'Message', 'ann.h_when' => 'How long it runs', 'ann.h_who' => 'Who sees it, and how often',
  'ann.f_title_en' => 'Title (English)', 'ann.f_title_bn' => 'Title (Bangla, optional)',
  'ann.f_body_en' => 'Message (English, optional)', 'ann.f_body_bn' => 'Message (Bangla, optional)',
  'ann.body_hint' => 'Short text. You can use **bold**, *italic*, lists and [links](/page). Bangla visitors see the Bangla text when you write it, otherwise the English one.',
  'ann.f_btn_en' => 'Button text (English, optional)', 'ann.f_btn_bn' => 'Button text (Bangla, optional)',
  'ann.f_url' => 'Button link (optional)', 'ann.url_hint' => 'A page on this site (like /explore) or a full address starting with https://. Needs button text.',
  'ann.f_tone' => 'Look',
  'ann.f_duration' => 'Show it for', 'ann.dur_dates' => 'Use the start and end below', 'ann.dur_1h' => 'The next hour', 'ann.dur_6h' => 'The next 6 hours', 'ann.dur_1d' => 'The next day', 'ann.dur_3d' => 'The next 3 days', 'ann.dur_7d' => 'The next 7 days',
  'ann.dur_hint' => 'A quick choice starts it now and ends it after that time; it replaces the dates below.',
  'ann.f_starts' => 'Starts (optional)', 'ann.f_ends' => 'Ends (optional)', 'ann.dates_hint' => 'Empty start = now. Empty end = until you pause or delete it. Times follow the site time zone.',
  'ann.f_audience' => 'Who sees it', 'ann.f_show_on' => 'Where', 'ann.f_repeat' => 'How often',
  'ann.repeat_hint' => 'Once per person remembers the choice in the visitor’s browser. If you edit the announcement, it is shown again to everyone.',
  'ann.err_title' => 'Write a title in English.', 'ann.err_url' => 'The link must be a page on this site (starting with /) or a full https:// address.', 'ann.err_label' => 'Write the button text.', 'ann.err_dates' => 'The end must be after the start.',
  'ann.close' => 'Close', 'ann.got_it' => 'Got it', 'ann.not_now' => 'Not now', 'ann.preview_note' => 'Preview: only you see this. Closing it is not remembered.',
];
