-- Phase 2 / session 13: announcement pop-ups (moderator portal), real Cookie Policy, Privacy Policy and Terms texts.
CREATE TABLE IF NOT EXISTS announcements (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title_en VARCHAR(160) NOT NULL,
  title_bn VARCHAR(160) NULL,
  body_en TEXT NULL,
  body_bn TEXT NULL,
  button_label_en VARCHAR(60) NULL,
  button_label_bn VARCHAR(60) NULL,
  button_url VARCHAR(255) NULL,
  tone ENUM('info','success','warning','urgent') NOT NULL DEFAULT 'info',
  audience ENUM('all','guests','members') NOT NULL DEFAULT 'all',
  show_on ENUM('all','home') NOT NULL DEFAULT 'all',
  repeat_mode ENUM('once','session','always') NOT NULL DEFAULT 'once',
  starts_at DATETIME NULL,
  ends_at DATETIME NULL,
  status ENUM('active','paused') NOT NULL DEFAULT 'active',
  created_by INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_live (status, starts_at, ends_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

UPDATE pages SET body_en = 'Last updated: {{year}}

{{site_name}} is a publication of {{university_name}} where students and teachers publish articles and readers can read, react and comment. This policy explains what personal information we handle, why, who can see it, and what choices you have.

## Information we collect
**Account and profile.** Accounts are created by the editors. We hold your name, your university ID or login number, your role (student, teacher, moderator, administrator or reader), your department, and your sign-in password, which is stored only as a salted hash, never in readable form. Students and teachers may also add profile details such as a photo, bio, interests, links, session and batch, or designation. Depending on your role, the profile form may also ask for a phone number, address, blood group, or parents'' names. These are used by the editors for identity and record purposes and are visible to authorised staff.

**Email address.** Used for verification, password recovery, security codes and the notifications you choose to receive.

**Reader accounts.** Readers may register with an email address and a password, or with Google where that option is offered. We receive the name and email address that Google shares with us, not your Google password.

**What you write and do.** Articles and drafts, versions of them, comments, likes and dislikes, bookmarks, co-author invitations, and the notifications we create for you.

**Security and technical records.** Sign-in attempts with the IP address they came from (to stop password guessing), a list of your signed-in devices with an approximate description of the browser, records of important actions such as logins, password changes and moderation decisions (the audit log), and your two-step verification settings (secrets and backup codes are stored protected). Article read counts are kept as totals and do not identify you.

**Messages you send us.** If you send an advertising enquiry or contact us, we keep the details you give so that we can reply.

## What is public
Published articles show the author''s name and, if the author has a complete and public profile, a link to their public page. A public page shows the details that are visible to visitors: by default the name, photo, department, session or designation, bio, interests, links and published articles. Each person controls, in their profile, which optional details are visible (this includes email address, phone number, address, blood group and parents'' names, which are visible only if you switch them on or if the site rules for your role make them public; the form tells you which). You can hide your whole public page at any time. Comments show the commenter''s name.

Articles set to *unlisted* can be opened by anyone who has the link. Articles set to *private* are visible only to the author and the editors.

## How we use information
- To run the site: sign-in, publishing, review and moderation.
- To keep accounts and the site secure and to investigate abuse.
- To send the emails and in-site notifications described above.
- To show readers who wrote what and to produce the magazine and print versions of published work.
- To reply to messages and advertising enquiries.

We do not sell personal information, and we do not use it for advertising profiles.

## Who can see it
- **You**, through your profile and security pages.
- **Editors and administrators**, as far as their work requires. Their actions are recorded in the audit log.
- **The public**, only what is listed under "What is public".
- **Service providers** that help us run the site, such as the email service we send mail through and the server host. They handle data only to provide that service.
- **Google**, only if Google sign-in or Google advertising is turned on (see our [Cookie Policy](/cookies)).
- **Authorities**, if the law requires us to disclose information.

## How long we keep it
- Accounts and published work are kept for as long as the publication exists, so that published articles remain a lasting archive. If you leave the university you may ask us to hide your profile or close your account.
- In-site notifications are removed automatically after a set time (90 days by default).
- Sent-email logs are removed after 90 days.
- Security records are kept for as long as needed to protect the site.
- Backups made by the administrators are kept for a limited time and are protected.

## Security
Passwords are hashed. Sign-in has lockout against guessing. Two-step verification with an authenticator app or email code is available and may be required for staff. Pages are served over HTTPS where the administrators have set it up. No system is perfectly secure, so please use a strong, unique password and tell us if you suspect a problem.

## Your choices and rights
You can edit your profile, hide your public page, turn email notifications on or off, sign out of other devices and change your password. You can ask us to see the information we hold about you, to correct it, or to remove it, subject to the need to keep an accurate record of published work and to follow the law. Write to {{contact_email}}.

## Children
The site is meant for members of the university and its readers. If you believe a young person has given us information without the permission of a parent or guardian, tell us and we will review it.

## Changes to this policy
If we change this policy in a meaningful way we will update the date above and, where it matters, tell signed-in users.

## Contact
{{site_name}}, {{university_name}}. Email: {{contact_email}}

See also our [Cookie Policy](/cookies) and [Terms and Conditions](/terms).', body_bn = 'সর্বশেষ হালনাগাদ: {{year}}

{{site_name}} হলো {{university_name}}-এর একটি প্রকাশনা, যেখানে শিক্ষার্থী ও শিক্ষকেরা লেখা প্রকাশ করেন এবং পাঠকেরা পড়তে, প্রতিক্রিয়া জানাতে ও মন্তব্য করতে পারেন। এই নীতিতে বলা হয়েছে আমরা কোন ব্যক্তিগত তথ্য নিয়ে কাজ করি, কেন করি, কারা তা দেখতে পারেন, এবং আপনার কী কী পছন্দ আছে।

## আমরা যে তথ্য সংগ্রহ করি
**অ্যাকাউন্ট ও প্রোফাইল।** অ্যাকাউন্ট তৈরি করেন সম্পাদকেরা। আমাদের কাছে থাকে আপনার নাম, বিশ্ববিদ্যালয়ের আইডি বা লগইন নম্বর, আপনার ভূমিকা (শিক্ষার্থী, শিক্ষক, মডারেটর, প্রশাসক বা পাঠক), বিভাগ, এবং আপনার সাইন ইনের পাসওয়ার্ড, যা শুধু সল্টসহ হ্যাশ হিসেবে রাখা হয়, পড়ার মতো আকারে কখনোই নয়। শিক্ষার্থী ও শিক্ষকেরা ছবি, পরিচিতি, আগ্রহ, লিংক, সেশন ও ব্যাচ বা পদবির মতো প্রোফাইল তথ্যও দিতে পারেন। ভূমিকা অনুযায়ী প্রোফাইল ফর্মে ফোন নম্বর, ঠিকানা, রক্তের গ্রুপ বা পিতা-মাতার নামও চাওয়া হতে পারে। এগুলো সম্পাদকেরা পরিচয় ও নথির প্রয়োজনে ব্যবহার করেন এবং অনুমোদিত কর্মীরা দেখতে পারেন।

**ইমেইল ঠিকানা।** যাচাই, পাসওয়ার্ড পুনরুদ্ধার, নিরাপত্তা কোড এবং আপনার বেছে নেওয়া বিজ্ঞপ্তি পাঠাতে ব্যবহৃত হয়।

**পাঠকের অ্যাকাউন্ট।** পাঠকেরা ইমেইল ও পাসওয়ার্ড দিয়ে, বা যেখানে সুযোগ আছে সেখানে গুগল দিয়ে নিবন্ধন করতে পারেন। গুগল আমাদের সঙ্গে যে নাম ও ইমেইল ঠিকানা শেয়ার করে, শুধু সেটাই আমরা পাই; আপনার গুগলের পাসওয়ার্ড নয়।

**আপনার লেখা ও কার্যক্রম।** লেখা ও খসড়া এবং সেগুলোর সংস্করণ, মন্তব্য, লাইক ও ডিসলাইক, বুকমার্ক, সহ-লেখকের আমন্ত্রণ, এবং আপনার জন্য তৈরি বিজ্ঞপ্তি।

**নিরাপত্তা ও কারিগরি রেকর্ড।** সাইন ইনের চেষ্টা ও তার আইপি ঠিকানা (পাসওয়ার্ড অনুমান ঠেকাতে), আপনার সাইন ইন করা ডিভাইসের তালিকা ও ব্রাউজারের মোটামুটি বিবরণ, গুরুত্বপূর্ণ কাজের রেকর্ড (লগইন, পাসওয়ার্ড বদল, মডারেশন সিদ্ধান্ত; অডিট লগ), এবং আপনার দ্বি-ধাপ যাচাইয়ের সেটিংস (গোপন কী ও ব্যাকআপ কোড সুরক্ষিতভাবে রাখা হয়)। লেখার পঠন-সংখ্যা মোট সংখ্যা হিসেবে রাখা হয় এবং তা আপনাকে শনাক্ত করে না।

**আপনি আমাদের যে বার্তা পাঠান।** বিজ্ঞাপনের অনুসন্ধান বা যোগাযোগের বার্তা পাঠালে উত্তর দিতে আপনার দেওয়া তথ্য আমরা রাখি।

## যা প্রকাশ্য
প্রকাশিত লেখায় লেখকের নাম দেখা যায়, এবং লেখকের প্রোফাইল সম্পূর্ণ ও প্রকাশ্য হলে তাঁর প্রকাশ্য পাতার লিংক থাকে। প্রকাশ্য পাতায় দর্শকদের জন্য দৃশ্যমান তথ্য দেখানো হয়: সাধারণত নাম, ছবি, বিভাগ, সেশন বা পদবি, পরিচিতি, আগ্রহ, লিংক ও প্রকাশিত লেখা। কোন ঐচ্ছিক তথ্য দেখা যাবে তা প্রত্যেকে নিজের প্রোফাইলে ঠিক করেন (এর মধ্যে ইমেইল, ফোন, ঠিকানা, রক্তের গ্রুপ ও পিতা-মাতার নাম আছে; এগুলো শুধু তখনই দৃশ্যমান হয় যখন আপনি চালু করেন বা আপনার ভূমিকার জন্য সাইটের নিয়মে প্রকাশ্য করা থাকে; ফর্মে তা জানানো হয়)। যেকোনো সময় আপনি পুরো প্রকাশ্য পাতা লুকাতে পারেন। মন্তব্যে মন্তব্যকারীর নাম দেখা যায়।

*তালিকাবহির্ভূত* লেখা লিংক থাকলে যে কেউ খুলতে পারেন। *ব্যক্তিগত* লেখা শুধু লেখক ও সম্পাদকেরা দেখতে পারেন।

## আমরা তথ্য কীভাবে ব্যবহার করি
- সাইট চালাতে: সাইন ইন, প্রকাশনা, পর্যালোচনা ও মডারেশন।
- অ্যাকাউন্ট ও সাইটের নিরাপত্তা রক্ষা এবং অপব্যবহার তদন্ত করতে।
- উপরে বলা ইমেইল ও সাইটের ভেতরের বিজ্ঞপ্তি পাঠাতে।
- পাঠকদের দেখাতে কে কী লিখেছেন, এবং প্রকাশিত লেখার ম্যাগাজিন ও মুদ্রণ সংস্করণ বানাতে।
- বার্তা ও বিজ্ঞাপনের অনুসন্ধানের উত্তর দিতে।

আমরা ব্যক্তিগত তথ্য বিক্রি করি না এবং বিজ্ঞাপনের প্রোফাইল বানাতে ব্যবহার করি না।

## কারা দেখতে পারেন
- **আপনি নিজে**, আপনার প্রোফাইল ও নিরাপত্তা পাতার মাধ্যমে।
- **সম্পাদক ও প্রশাসকেরা**, তাঁদের কাজের প্রয়োজনে যতটুকু দরকার। তাঁদের কাজ অডিট লগে লেখা থাকে।
- **সর্বসাধারণ**, শুধু "যা প্রকাশ্য" অংশে বলা তথ্য।
- **সেবাদাতা প্রতিষ্ঠান**, যারা সাইট চালাতে সাহায্য করে, যেমন যে ইমেইল সেবা দিয়ে আমরা মেইল পাঠাই এবং সার্ভারের হোস্ট। তারা শুধু ওই সেবা দিতে তথ্য নিয়ে কাজ করে।
- **গুগল**, শুধু গুগল দিয়ে সাইন ইন বা গুগলের বিজ্ঞাপন চালু থাকলে (আমাদের [কুকি নীতি](/cookies) দেখুন)।
- **কর্তৃপক্ষ**, আইন বাধ্য করলে।

## কত দিন রাখি
- অ্যাকাউন্ট ও প্রকাশিত লেখা প্রকাশনাটি যতদিন থাকে ততদিন রাখা হয়, যাতে প্রকাশিত লেখা স্থায়ী সংরক্ষণাগার হিসেবে থাকে। বিশ্ববিদ্যালয় ছাড়লে আপনি প্রোফাইল লুকাতে বা অ্যাকাউন্ট বন্ধ করতে বলতে পারেন।
- সাইটের ভেতরের বিজ্ঞপ্তি নির্দিষ্ট সময় পর নিজে থেকে মুছে যায় (সাধারণত ৯০ দিন)।
- পাঠানো ইমেইলের লগ ৯০ দিন পর মুছে যায়।
- নিরাপত্তা রেকর্ড সাইট রক্ষার জন্য যতদিন দরকার ততদিন রাখা হয়।
- প্রশাসকদের নেওয়া ব্যাকআপ সীমিত সময় রাখা হয় এবং সুরক্ষিত থাকে।

## নিরাপত্তা
পাসওয়ার্ড হ্যাশ করা হয়। অনুমান ঠেকাতে সাইন ইনে লকআউট আছে। অথেনটিকেটর অ্যাপ বা ইমেইল কোডের দ্বি-ধাপ যাচাই আছে এবং কর্মীদের জন্য তা বাধ্যতামূলক করা যেতে পারে। প্রশাসকেরা HTTPS চালু করলে পাতা HTTPS-এ দেওয়া হয়। কোনো ব্যবস্থাই পুরোপুরি নিরাপদ নয়, তাই শক্ত ও অনন্য পাসওয়ার্ড ব্যবহার করুন এবং সমস্যার সন্দেহ হলে আমাদের জানান।

## আপনার পছন্দ ও অধিকার
আপনি প্রোফাইল সম্পাদনা করতে, প্রকাশ্য পাতা লুকাতে, ইমেইল বিজ্ঞপ্তি চালু বা বন্ধ করতে, অন্য ডিভাইস থেকে সাইন আউট করতে এবং পাসওয়ার্ড বদলাতে পারেন। আমাদের কাছে আপনার যে তথ্য আছে তা দেখতে, সংশোধন করতে বা মুছতে বলতে পারেন; তবে প্রকাশিত লেখার সঠিক নথি রাখার প্রয়োজন এবং আইন মানার বাধ্যবাধকতা বিবেচনায় থাকবে। লিখুন: {{contact_email}}

## শিশুদের তথ্য
সাইটটি বিশ্ববিদ্যালয়ের সদস্য ও এর পাঠকদের জন্য। কোনো অপ্রাপ্তবয়স্ক অভিভাবকের অনুমতি ছাড়া তথ্য দিয়েছে বলে মনে করলে আমাদের জানান, আমরা বিষয়টি দেখব।

## এই নীতির পরিবর্তন
নীতিতে উল্লেখযোগ্য পরিবর্তন আনলে আমরা উপরের তারিখ হালনাগাদ করব এবং প্রয়োজনে সাইন ইন করা ব্যবহারকারীদের জানাব।

## যোগাযোগ
{{site_name}}, {{university_name}}। ইমেইল: {{contact_email}}

আরও দেখুন আমাদের [কুকি নীতি](/cookies) এবং [শর্তাবলি](/terms)।' WHERE slug = 'privacy' AND body_en LIKE '*Draft template%';

UPDATE pages SET body_en = 'Last updated: {{year}}

By using {{site_name}} you agree to these terms. If you do not agree, please do not use the site.

## Using the site
Reading is open to everyone. Writing, commenting, reacting and bookmarking need an account. Accounts are created by the editors or, for readers, by registering. You must give true information, keep your password private, and use your own account only. You are responsible for what happens under your account; tell us at once if you think someone else is using it.

## Your content
You remain the author and owner of what you write. By submitting an article, comment or other content you confirm that:
- it is your own work, or you have the right to use and share it;
- it does not copy other people''s work without clear credit and, where needed, permission, and it cites its sources;
- it does not break the law or anyone''s rights.

You give {{site_name}} and {{university_name}} a non-exclusive licence to store, display, share, translate for display, format, archive, and print or export your published work (including in our magazines and PDF versions) for as long as it is part of the publication. You can ask us to archive or remove an article, and we will consider the request together with the need to keep an honest record of what was published.

## Review and moderation
Articles are reviewed before they appear. Editors may accept, ask for changes, reject, edit minor errors, label, feature, archive or remove content, and may hide comments, at their discretion and to keep the publication accurate, lawful and respectful. A review label (for example "editor reviewed") describes the check that was done and is not a guarantee that every statement is correct. Opinions in articles and comments belong to their authors, not to {{site_name}} or {{university_name}}.

## Conduct
Be respectful. You must not post or send anything that is:
- hateful, abusive, threatening, harassing or discriminatory;
- false or misleading in a way that could cause harm, or that pretends to come from someone else;
- plagiarised, or copied from the work of others without permission;
- sexually explicit, violent, or unlawful;
- spam, advertising without our agreement, or malicious code.

You must not try to break into accounts or the system, overload the site, collect other people''s personal information in bulk, or bypass security or access limits.

## Comments and reactions
Comments are public under your name. Please keep them on topic and kind. Anyone can report a comment; editors may hide or remove it. Repeated or serious breaches can lead to your account being limited or suspended.

## Advertising and sponsored content
Advertisements and sponsored articles are always labelled as such and do not replace editorial articles. Advertisers are responsible for the accuracy and legality of their content. We may refuse any advertisement.

## Links and third parties
The site may link to other websites. We do not control them and are not responsible for their content or practices.

## Ownership of the site
The articles and comments belong to their authors. The site''s software is open source and is available under the GNU General Public License version 3 or later; its licence terms apply to the software, not to the articles. Names and logos of the university and of {{site_name}} may not be used to suggest endorsement without permission.

## Copyright and complaints
If you believe something on the site infringes your rights or is wrong, write to {{contact_email}} with the page address and a short explanation. We will look into it and may remove or correct the content.

## Availability and changes to the service
We try to keep the site available and the content accurate, but we provide it "as is" and cannot promise it will always be free of errors, interruptions or loss. We may change, pause or end features, and we may change these terms; the date at the top shows the latest version. Continuing to use the site after a change means you accept it.

## Limits of responsibility
To the extent the law allows, {{site_name}} and {{university_name}} are not responsible for loss or damage resulting from your use of the site or from reliance on content published by its authors. Nothing in these terms limits rights that the law does not allow to be limited.

## Suspension and ending
We may suspend or close an account that breaks these terms or puts the site or others at risk. You may stop using the site at any time and may ask for your account to be closed.

## Governing law
These terms are governed by the laws that apply where {{university_name}} is located.

## Contact
Questions about these terms: {{contact_email}}

See also our [Privacy Policy](/privacy) and [Cookie Policy](/cookies).', body_bn = 'সর্বশেষ হালনাগাদ: {{year}}

{{site_name}} ব্যবহার করলে আপনি এই শর্তাবলিতে সম্মত হচ্ছেন। সম্মত না হলে অনুগ্রহ করে সাইটটি ব্যবহার করবেন না।

## সাইট ব্যবহার
পড়ার সুযোগ সবার জন্য খোলা। লেখা, মন্তব্য, প্রতিক্রিয়া জানানো ও বুকমার্ক করতে অ্যাকাউন্ট লাগে। অ্যাকাউন্ট তৈরি করেন সম্পাদকেরা, আর পাঠকেরা নিজে নিবন্ধন করেন। আপনাকে সঠিক তথ্য দিতে হবে, পাসওয়ার্ড গোপন রাখতে হবে এবং শুধু নিজের অ্যাকাউন্ট ব্যবহার করতে হবে। আপনার অ্যাকাউন্টে যা ঘটে তার দায় আপনার; অন্য কেউ ব্যবহার করছে বলে সন্দেহ হলে এখনই আমাদের জানান।

## আপনার লেখা
আপনি যা লেখেন তার লেখক ও মালিক আপনিই থাকেন। লেখা, মন্তব্য বা অন্য কিছু জমা দিয়ে আপনি নিশ্চিত করছেন যে:
- এটি আপনার নিজের কাজ, অথবা এটি ব্যবহার ও শেয়ার করার অধিকার আপনার আছে;
- এটি অন্যের কাজ স্পষ্ট স্বীকৃতি ও প্রয়োজনে অনুমতি ছাড়া নকল করেনি, এবং সূত্র উল্লেখ করেছে;
- এটি আইন বা কারও অধিকার লঙ্ঘন করে না।

আপনি {{site_name}} ও {{university_name}}-কে আপনার প্রকাশিত লেখা সংরক্ষণ, প্রদর্শন, শেয়ার, প্রদর্শনের জন্য অনুবাদ, বিন্যাস, সংরক্ষণাগারে রাখা এবং ছাপা বা রপ্তানি (আমাদের ম্যাগাজিন ও পিডিএফ সংস্করণসহ) করার একটি অ-একচেটিয়া লাইসেন্স দিচ্ছেন, যতদিন লেখাটি প্রকাশনার অংশ থাকে। আপনি লেখাটি আর্কাইভ বা সরানোর অনুরোধ করতে পারেন; কী প্রকাশিত হয়েছিল তার সৎ নথি রাখার প্রয়োজন মাথায় রেখে আমরা তা বিবেচনা করব।

## পর্যালোচনা ও মডারেশন
লেখা প্রকাশের আগে পর্যালোচনা করা হয়। প্রকাশনাকে নির্ভুল, বৈধ ও শালীন রাখতে সম্পাদকেরা নিজেদের বিবেচনায় লেখা গ্রহণ করতে, পরিবর্তন চাইতে, বাতিল করতে, ছোটখাটো ভুল সম্পাদনা করতে, লেবেল দিতে, বিশেষায়িত করতে, আর্কাইভ বা সরাতে এবং মন্তব্য লুকাতে পারেন। পর্যালোচনার লেবেল (যেমন "সম্পাদক পর্যালোচিত") কী যাচাই হয়েছে তা জানায়; প্রতিটি বক্তব্য নির্ভুল হওয়ার নিশ্চয়তা নয়। লেখা ও মন্তব্যের মতামত লেখকদের নিজস্ব, {{site_name}} বা {{university_name}}-এর নয়।

## আচরণ
শ্রদ্ধাশীল থাকুন। আপনি এমন কিছু পোস্ট বা পাঠাতে পারবেন না যা:
- ঘৃণাপূর্ণ, গালাগালিমূলক, হুমকিমূলক, হয়রানিমূলক বা বৈষম্যমূলক;
- মিথ্যা বা এমনভাবে বিভ্রান্তিকর যা ক্ষতি করতে পারে, অথবা অন্য কারও নাম ভাঙিয়ে পাঠানো;
- চুরি করা লেখা, বা অনুমতি ছাড়া অন্যের কাজ থেকে নকল করা;
- যৌন উত্তেজক, সহিংস বা বেআইনি;
- স্প্যাম, আমাদের সম্মতি ছাড়া বিজ্ঞাপন, বা ক্ষতিকর কোড।

আপনি অ্যাকাউন্ট বা সিস্টেমে অনুপ্রবেশের চেষ্টা, সাইটে অতিরিক্ত চাপ সৃষ্টি, অন্যদের ব্যক্তিগত তথ্য ব্যাপকভাবে সংগ্রহ, বা নিরাপত্তা ও প্রবেশের সীমা এড়ানোর চেষ্টা করতে পারবেন না।

## মন্তব্য ও প্রতিক্রিয়া
মন্তব্য আপনার নামে প্রকাশ্য। অনুগ্রহ করে বিষয়ের মধ্যে থাকুন এবং ভদ্র থাকুন। যে কেউ মন্তব্য রিপোর্ট করতে পারেন; সম্পাদকেরা তা লুকাতে বা সরাতে পারেন। বারবার বা গুরুতর লঙ্ঘনে আপনার অ্যাকাউন্ট সীমিত বা স্থগিত হতে পারে।

## বিজ্ঞাপন ও স্পনসরড বিষয়বস্তু
বিজ্ঞাপন ও স্পনসরড লেখা সবসময় সেভাবেই চিহ্নিত থাকে এবং সম্পাদকীয় লেখার জায়গা নেয় না। বিজ্ঞাপনদাতারা নিজেদের বিষয়বস্তুর সঠিকতা ও বৈধতার জন্য দায়ী। যেকোনো বিজ্ঞাপন আমরা প্রত্যাখ্যান করতে পারি।

## লিংক ও তৃতীয় পক্ষ
সাইটে অন্য ওয়েবসাইটের লিংক থাকতে পারে। সেগুলো আমাদের নিয়ন্ত্রণে নেই, এবং তাদের বিষয়বস্তু বা চর্চার দায় আমাদের নয়।

## সাইটের মালিকানা
লেখা ও মন্তব্য তাদের লেখকদের। সাইটের সফটওয়্যার ওপেন সোর্স এবং GNU জেনারেল পাবলিক লাইসেন্স সংস্করণ ৩ বা পরবর্তী সংস্করণে পাওয়া যায়; লাইসেন্সের শর্ত সফটওয়্যারের জন্য, লেখার জন্য নয়। বিশ্ববিদ্যালয় ও {{site_name}}-এর নাম ও লোগো অনুমতি ছাড়া সমর্থন বোঝাতে ব্যবহার করা যাবে না।

## কপিরাইট ও অভিযোগ
সাইটের কোনো কিছু আপনার অধিকার লঙ্ঘন করছে বা ভুল মনে হলে পাতার ঠিকানা ও সংক্ষিপ্ত ব্যাখ্যাসহ {{contact_email}}-এ লিখুন। আমরা বিষয়টি দেখব এবং বিষয়বস্তু সরাতে বা সংশোধন করতে পারি।

## সেবার প্রাপ্যতা ও পরিবর্তন
আমরা সাইট চালু ও বিষয়বস্তু নির্ভুল রাখার চেষ্টা করি, তবে সেবাটি "যেমন আছে" অবস্থায় দেওয়া হয় এবং সবসময় ভুল, বিঘ্ন বা তথ্য হারানো থেকে মুক্ত থাকবে এমন প্রতিশ্রুতি দিতে পারি না। আমরা কোনো সুবিধা বদলাতে, থামাতে বা বন্ধ করতে এবং এই শর্তাবলি পরিবর্তন করতে পারি; উপরের তারিখ সর্বশেষ সংস্করণ দেখায়। পরিবর্তনের পর সাইট ব্যবহার চালিয়ে গেলে আপনি তা মেনে নিচ্ছেন।

## দায়ের সীমা
আইন যতটা অনুমতি দেয়, সাইট ব্যবহার বা লেখকদের প্রকাশিত বিষয়বস্তুর ওপর নির্ভর করার কারণে হওয়া ক্ষতির দায় {{site_name}} ও {{university_name}} নেবে না। আইন যে অধিকার সীমিত করতে দেয় না, এই শর্তাবলির কিছুই তা সীমিত করে না।

## স্থগিত ও সমাপ্তি
কেউ এই শর্ত ভাঙলে বা সাইট বা অন্যদের ঝুঁকিতে ফেললে আমরা তাঁর অ্যাকাউন্ট স্থগিত বা বন্ধ করতে পারি। আপনি যেকোনো সময় সাইট ব্যবহার বন্ধ করতে এবং অ্যাকাউন্ট বন্ধ করতে বলতে পারেন।

## প্রযোজ্য আইন
{{university_name}} যেখানে অবস্থিত, সেখানে প্রযোজ্য আইন এই শর্তাবলি নিয়ন্ত্রণ করবে।

## যোগাযোগ
এই শর্তাবলি নিয়ে প্রশ্ন: {{contact_email}}

আরও দেখুন আমাদের [গোপনীয়তা নীতি](/privacy) এবং [কুকি নীতি](/cookies)।' WHERE slug = 'terms' AND body_en LIKE '*Draft template%';

INSERT IGNORE INTO pages (slug, title_en, title_bn, body_en, body_bn, status, is_system) VALUES ('cookies', 'Cookie Policy', 'কুকি নীতি', 'Last updated: {{year}}

This page explains which cookies and similar browser storage {{site_name}} uses, why, and how you can control them. We keep it to what is needed to run the site. **We do not use advertising or tracking cookies of our own, and we do not run analytics that follow you around the web.**

## What a cookie is
A cookie is a small text file that a website stores in your browser. "Similar storage" means other small pieces of data kept on your device, such as local storage and the offline cache used by the installable app.

## Cookies that are strictly necessary
These make the site work. They are set without asking because the site cannot work without them.

- **ujsess (session).** Keeps you signed in and protects forms against forged requests (CSRF). It is a session cookie: it is removed when you close the browser, and the server also signs you out after a period of inactivity. It is marked HttpOnly and SameSite=Lax, and Secure when the site is opened over HTTPS.
- **lang (language).** Remembers whether you chose English or Bangla. Kept for one year.
- **theme (appearance).** Remembers whether you chose the light or the dark theme. Kept for one year.

## Cookies you choose to turn on
- **ujtd (trusted device).** Set only if you sign in with two-step verification and tick the option to trust this browser. It lets you skip the extra code on this browser for a limited number of days (30 by default). It holds a random token, not your password. You can remove it by signing out of all devices or by removing the device in Security, and your browser can delete it at any time.

## Other storage on your device
- **Offline reading (installable app).** If the app features are on, your browser may keep copies of the design files and the public articles you opened, so they open without a connection. Pages from your account, the writing and moderation tools, notifications and bookmarks are never kept. Saved pages are deleted when you sign out. You can also clear them in your browser''s site settings.
- **Announcement notices (uj-ann-…, in local or session storage).** When an announcement pop-up is shown, your browser remembers that you closed it so it is not shown again. Nothing is sent to us.
- **Ad consent (gads_consent, in local storage).** Only if advertising from Google is switched on and the consent banner is shown: it remembers your answer so we do not ask again on every page.

## Third-party cookies
By default, fonts and icons are served by this site itself, so your browser does not contact other companies to display pages.

Third-party cookies can appear only in two optional cases that the site administrators control:

- **Sign in with Google**, when it is offered: Google''s own pages may set cookies on Google''s domains while you sign in. See Google''s policies for details.
- **Advertising from Google**, when it is switched on: Google may use cookies to show and measure ads. If the consent banner is on, Google''s script loads only after you agree. If you decline, no Google advertising script is loaded. You can also manage personalised ads in your Google account''s ad settings.

Sponsored articles written by our editors and sponsors are plain content and set no cookies.

## What we do not do
- We do not sell cookie data.
- We do not build advertising profiles of our own.
- We do not use social-media tracking pixels. Share buttons are simple links.

## How to control cookies
You can block or delete cookies in your browser settings. If you block the necessary cookies, you will not be able to sign in, and the language and theme will not be remembered. Browser help pages explain how to do this for Chrome, Firefox, Safari, Edge and others.

## Changes
If we add a new cookie or change how one is used, we will update this page and its date.

## Contact
Questions about this policy: {{contact_email}}

See also our [Privacy Policy](/privacy) and [Terms and Conditions](/terms).', 'সর্বশেষ হালনাগাদ: {{year}}

এই পাতায় বলা হয়েছে {{site_name}} কোন কুকি ও অনুরূপ ব্রাউজার-সংরক্ষণ ব্যবহার করে, কেন করে, এবং আপনি কীভাবে সেগুলো নিয়ন্ত্রণ করতে পারেন। সাইট চালাতে যতটুকু দরকার, শুধু ততটুকুই আমরা ব্যবহার করি। **আমরা নিজেদের কোনো বিজ্ঞাপন বা ট্র্যাকিং কুকি ব্যবহার করি না, এবং ইন্টারনেটজুড়ে আপনাকে অনুসরণ করে এমন কোনো অ্যানালিটিক্স চালাই না।**

## কুকি কী
কুকি হলো ছোট একটি টেক্সট ফাইল, যা ওয়েবসাইট আপনার ব্রাউজারে সংরক্ষণ করে। "অনুরূপ সংরক্ষণ" বলতে আপনার ডিভাইসে রাখা অন্যান্য ছোট তথ্য বোঝানো হয়েছে, যেমন লোকাল স্টোরেজ এবং ইনস্টল করা অ্যাপের অফলাইন ক্যাশ।

## একান্ত প্রয়োজনীয় কুকি
এগুলো সাইট চালানোর জন্য দরকার। এগুলো ছাড়া সাইট কাজ করে না, তাই আলাদা করে অনুমতি চাওয়া হয় না।

- **ujsess (সেশন):** আপনাকে সাইন ইন রাখে এবং ফর্মকে জাল অনুরোধ (CSRF) থেকে রক্ষা করে। এটি সেশন কুকি: ব্রাউজার বন্ধ করলে মুছে যায়, আর নিষ্ক্রিয় থাকলে সার্ভারও একসময় আপনাকে সাইন আউট করে দেয়। এটি HttpOnly ও SameSite=Lax, এবং HTTPS-এ সাইট খুললে Secure।
- **lang (ভাষা):** আপনি ইংরেজি না বাংলা বেছে নিয়েছেন তা মনে রাখে। এক বছর থাকে।
- **theme (থিম):** আপনি হালকা না গাঢ় থিম বেছে নিয়েছেন তা মনে রাখে। এক বছর থাকে।

## যে কুকি আপনি নিজে চালু করেন
- **ujtd (বিশ্বস্ত ডিভাইস):** শুধু তখনই বসে, যখন আপনি দ্বি-ধাপ যাচাইয়ের মাধ্যমে সাইন ইন করে "এই ব্রাউজারকে বিশ্বাস করুন" বেছে নেন। এতে নির্দিষ্ট কিছু দিন (সাধারণত ৩০ দিন) এই ব্রাউজারে বাড়তি কোড লাগে না। এতে থাকে একটি এলোমেলো টোকেন, আপনার পাসওয়ার্ড নয়। সব ডিভাইস থেকে সাইন আউট করলে বা নিরাপত্তা পাতা থেকে ডিভাইসটি সরালে এটি অকেজো হয়, আর ব্রাউজার থেকেও যেকোনো সময় মুছতে পারেন।

## আপনার ডিভাইসে অন্যান্য সংরক্ষণ
- **অফলাইনে পড়া (ইনস্টলযোগ্য অ্যাপ):** অ্যাপের সুবিধা চালু থাকলে আপনার ব্রাউজার ডিজাইনের ফাইল এবং আপনার খোলা প্রকাশ্য লেখার কপি রেখে দিতে পারে, যাতে ইন্টারনেট ছাড়াই খোলে। আপনার অ্যাকাউন্টের পাতা, লেখা ও সম্পাদনার টুল, বিজ্ঞপ্তি এবং বুকমার্ক কখনোই রাখা হয় না। সাইন আউট করলে সংরক্ষিত পাতা মুছে যায়। ব্রাউজারের সাইট সেটিংস থেকেও মুছতে পারেন।
- **ঘোষণার বার্তা (uj-ann-…, লোকাল বা সেশন স্টোরেজে):** কোনো ঘোষণার পপ-আপ দেখানো হলে আপনার ব্রাউজার মনে রাখে যে আপনি সেটি বন্ধ করেছেন, যাতে আবার দেখানো না হয়। আমাদের কাছে কিছু পাঠানো হয় না।
- **বিজ্ঞাপনে সম্মতি (লোকাল স্টোরেজে gads_consent):** শুধু তখনই, যখন গুগলের বিজ্ঞাপন চালু এবং সম্মতির ব্যানার দেখানো হয়। এতে আপনার উত্তর মনে রাখা হয়, যাতে প্রতিটি পাতায় আবার জিজ্ঞেস করতে না হয়।

## তৃতীয় পক্ষের কুকি
সাধারণ অবস্থায় ফন্ট ও আইকন এই সাইট নিজেই সরবরাহ করে, তাই পাতা দেখাতে আপনার ব্রাউজার অন্য কোনো কোম্পানির সঙ্গে যোগাযোগ করে না।

তৃতীয় পক্ষের কুকি আসতে পারে শুধু দুটি ঐচ্ছিক ক্ষেত্রে, যা সাইটের প্রশাসকেরা নিয়ন্ত্রণ করেন:

- **গুগল দিয়ে সাইন ইন** (যখন দেওয়া থাকে): সাইন ইনের সময় গুগলের নিজস্ব পাতা তাদের ডোমেইনে কুকি বসাতে পারে। বিস্তারিত গুগলের নীতিতে দেখুন।
- **গুগলের বিজ্ঞাপন** (যখন চালু থাকে): গুগল বিজ্ঞাপন দেখাতে ও মাপতে কুকি ব্যবহার করতে পারে। সম্মতির ব্যানার চালু থাকলে আপনি রাজি হওয়ার পরেই গুগলের স্ক্রিপ্ট লোড হয়। রাজি না হলে গুগলের কোনো বিজ্ঞাপন-স্ক্রিপ্ট লোড হয় না। আপনার গুগল অ্যাকাউন্টের বিজ্ঞাপন সেটিংসে ব্যক্তিগতকৃত বিজ্ঞাপনও নিয়ন্ত্রণ করতে পারেন।

আমাদের সম্পাদক ও স্পনসরদের লেখা স্পনসরড নিবন্ধ সাধারণ বিষয়বস্তু, এতে কোনো কুকি বসে না।

## আমরা যা করি না
- কুকির তথ্য বিক্রি করি না।
- নিজেরা বিজ্ঞাপনের প্রোফাইল বানাই না।
- সামাজিক মাধ্যমের ট্র্যাকিং পিক্সেল ব্যবহার করি না। শেয়ার বোতামগুলো সাধারণ লিংক।

## কুকি নিয়ন্ত্রণ
ব্রাউজারের সেটিংস থেকে কুকি আটকাতে বা মুছতে পারেন। প্রয়োজনীয় কুকি আটকে দিলে সাইন ইন করা যাবে না এবং ভাষা ও থিম মনে থাকবে না। ক্রোম, ফায়ারফক্স, সাফারি, এজ ইত্যাদির সহায়তা পাতায় এর নিয়ম দেওয়া আছে।

## পরিবর্তন
নতুন কুকি যোগ করলে বা কোনো কুকির ব্যবহার বদলালে আমরা এই পাতা ও এর তারিখ হালনাগাদ করব।

## যোগাযোগ
এই নীতি নিয়ে প্রশ্ন: {{contact_email}}

আরও দেখুন আমাদের [গোপনীয়তা নীতি](/privacy) এবং [শর্তাবলি](/terms)।', 'published', 1);

INSERT INTO menu_items (location, label_en, label_bn, url, sort_order, visible)
  SELECT 'footer', 'Cookie Policy', 'কুকি নীতি', '/cookies', 45, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM menu_items WHERE location = 'footer' AND url = '/cookies');
