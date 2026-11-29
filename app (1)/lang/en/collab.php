<?php
return [
  // privacy
  'priv.title' => 'Who can see this article', 'priv.public' => 'Public', 'priv.unlisted' => 'Unlisted', 'priv.private' => 'Private',
  'priv.public_d' => 'Everyone. Shown on the home page, Explore, search and your profile.',
  'priv.unlisted_d' => 'Only people with the link. Not listed anywhere and hidden from search engines.',
  'priv.private_d' => 'Only you, your co-authors, the teacher it is submitted to, and moderators.',
  'priv.note_unlisted' => 'This article is unlisted: only people with the link can find it, and search engines are asked to skip it.',
  'priv.note_private' => 'This article is private: only the author, co-authors, the teacher it was submitted to, and moderators can see it.',
  'priv.save' => 'Save', 'write.privacy_saved' => 'Visibility updated.',

  // for submission
  'sub.title' => 'For submission', 'sub.button' => 'This is for submission (assignment, project or report for a teacher)',
  'sub.hint' => 'Tell your teacher which course this work belongs to. It is shown on the article.',
  'sub.to' => 'Submitted to', 'sub.other_teacher' => 'Someone else (type the name below)', 'sub.name' => 'Teacher\'s name', 'sub.designation' => 'Designation',
  'sub.designation_hint' => 'Added automatically when the chosen teacher has filled it in on their profile.',
  'sub.code' => 'Course code', 'sub.course' => 'Course title', 'sub.badge' => 'Submission',
  'write.err_sub_to' => 'Choose the teacher this is submitted to, or type a name.',
  'write.err_course_code' => 'Enter the course code.', 'write.err_course_title' => 'Enter the course title.',

  // co-authors
  'collab.title' => 'Co-authors', 'collab.checkbox' => 'I am writing this with other authors',
  'collab.hint' => 'Add up to {n} students or teachers. Each of them must confirm before the article goes to the moderators.',
  'collab.search' => 'Find an author', 'collab.search_ph' => 'Type a name or university ID', 'collab.none_found' => 'Nobody found.',
  'collab.remove' => 'Remove', 'collab.confirm_hint' => 'People are invited when you press Save draft or Submit.',
  'collab.st_invited' => 'Waiting', 'collab.st_accepted' => 'Confirmed', 'collab.st_declined' => 'Declined',
  'collab.with' => 'with', 'collab.waiting_badge' => 'Waiting for {n} co-author(s)',
  'write.collab_waiting' => 'Saved. The article will go to the moderators as soon as the {n} co-author(s) you invited confirm.',
  'write.collab_waiting_info' => 'You pressed Submit, and some co-authors have not confirmed yet. The article goes to the moderators when the last one accepts.',
  'write.collab_cancel' => 'Stop waiting', 'write.collab_cancelled' => 'Stopped waiting. The article is a draft again.',
  'write.err_collab_declined' => 'A co-author declined. Remove them from the list (or ask them again later) before submitting.',
  'collab.page_intro' => 'Authors who invite you to write with them appear here. You can read the draft first. Nothing goes to the moderators until everyone confirms.',
  'collab.invites' => 'Invitations', 'collab.no_invites' => 'No invitations waiting.',
  'collab.invited_by' => 'Invited by {name}', 'collab.read_first' => 'Read it first:', 'collab.open_draft' => 'open the draft',
  'collab.accept' => 'Accept', 'collab.decline' => 'Decline', 'collab.confirm_decline' => 'Decline this invitation?',
  'collab.mine' => 'Articles I co-author', 'collab.no_mine' => 'You have not joined any article yet.', 'collab.writer' => 'Main author',
  'collab.accepted' => 'You joined as a co-author.', 'collab.declined' => 'Invitation declined.', 'collab.gone' => 'That invitation is no longer open.',
  'collab.card_d' => 'Write together with other authors.', 'collab.card_pending' => 'You have {n} invitation(s) waiting for an answer.', 'collab.card_btn' => 'Open',
  'collab.subs_title' => 'Work submitted to me', 'collab.subs_intro' => 'Assignments, projects and reports that students submitted to you, once they have been sent.',
  'collab.subs_empty' => 'Nothing has been submitted to you yet.', 'collab.sent_on' => 'Sent', 'collab.subs_card_d' => 'See what students have submitted to you.', 'collab.subs_btn' => 'Open',

  // editor extras
  'write.archived_info' => 'This article was archived. You can edit it and send it to the moderators again.',
  'write.edit_resubmit' => 'Edit and send again',
  'write.autosave_note' => 'Visibility, submission and co-author choices are saved with Save draft or Submit, not by autosave.',

  // email
  'email.collab_inv_s' => '{name} invited you to co-author "{title}"', 'email.collab_inv_h' => 'You were invited to co-author',
  'email.collab_inv_p' => '{name} would like you to be a co-author of "{title}". Read the draft and accept or decline.', 'email.collab_inv_btn' => 'See the invitation',
  'email.collab_yes_s' => '{name} accepted your invitation', 'email.collab_yes_h' => 'Co-author confirmed',
  'email.collab_yes_p' => '{name} accepted the invitation to co-author "{title}".', 'email.collab_yes_btn' => 'Open the article',
  'email.collab_no_s' => '{name} declined your invitation', 'email.collab_no_h' => 'Co-author declined',
  'email.collab_no_p' => '{name} declined the invitation to co-author "{title}". Your article was not sent yet.', 'email.collab_no_btn' => 'Open the article',
  'email.collab_sent_s' => 'Your article "{title}" was sent', 'email.collab_sent_h' => 'Everyone confirmed',
  'email.collab_sent_p' => 'All co-authors confirmed, so "{title}" was sent on.', 'email.collab_sent_btn' => 'My articles',

  // settings
  'set.h.priv' => 'Privacy, submissions and co-authors, related articles',
  'set.privacy_default' => 'Default visibility of a new article', 'set.privacy_default.hint' => 'Authors can change it for every article.',
  'set.opt.public' => 'Public', 'set.opt.unlisted' => 'Unlisted', 'set.opt.private' => 'Private',
  'set.submission_enabled' => 'Allow "For submission" articles', 'set.submission_enabled.hint' => 'Authors can name a teacher, course code and course title.',
  'set.submission_course_required' => 'Course code and title are required when submitting', 
  'set.submission_private_skips_review' => 'Private submissions skip the moderators', 'set.submission_private_skips_review.hint' => 'A private article marked "For submission" goes straight to its teacher instead of the moderator queue.',
  'set.collab_enabled' => 'Allow co-authors', 'set.collab_max' => 'Most co-authors per article',
  'set.related_count' => 'Related articles under an article', 'set.related_count.hint' => '0 hides the section.',
];
