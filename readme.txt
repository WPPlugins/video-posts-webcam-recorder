=== Webcam Microphone Screen Recorder - Media Capture ===
Contributors: videowhisper
Author: VideoWhisper.com
Author URI: https://videowhisper.com
Plugin Name: Webcam Microphone Screen Recorder - Media Capture
Plugin URI: https://demo.videowhisper.com/webcam-microphone-screen-recorder/
License: GPLv2
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Tags: screen recorder, video recorder, audio recorder, record video, media capture
Requires at least: 6.9
Requires PHP: 8.2
Tested up to: 7.2
Stable tag: 3.8.13

Record video, audio, photos and screens; review media in one workspace and send it to native content plugins with optional private storage.

== Description ==

Create video, audio, screen recordings, photos and screenshots directly in WordPress. Authors and administrators can preview, record, review and upload browser-captured media to the Media Library, then use it in posts or publish video through Video Share VOD.

= Destination checks before saving =

Before saving explains the selected destination requirements and offers Check destination without creating content. Current MicroPayments and Video Share VOD integrations check native formats and permissions; private preparation also needs configured storage and local media tools. A confirmed requirement failure keeps the source available for retry after correction. Earlier uncertain handoffs remain retained for native review and are not automatically created or published again.

= Creator publishing and returning fans =

* One creator workspace supports video/audio uploads and recordings plus webcam/screen snapshots, with native destinations for VOD, audio downloads, Picture Gallery or WordPress posts when available.
* Private video/audio preparation runs as persistent jobs with status, retry and current-permission checks; originals remain retained.
* Use reviewed publishing modes, per-user future approval and native WordPress privacy tools. Optional finished-job minimization leaves native content, media and access grants intact.


For guest visitors, this plugin sets an essential HttpOnly browser-session cookie on frontend visits to protect recording sessions. Guest recording requires cookies, and recording pages should not be served from a shared cache.

= Benefits = 
* Webcam, Microphone and Screen Capture: Record webcam video, microphone audio, screen capture with microphone, photos and screenshots in the browser.
* Preview and Review Workflow: Confirm permissions, preview the selected source, record, pause or resume, then review, discard, retry or accept the result.
* Device Switching: Switch between available cameras and microphones before recording.
* WordPress Media Library: Accepted media becomes an attachment with available browser metadata such as duration, codecs, resolution and frame rate.
* Editor Capture: The classic editor adds a Capture Media camera button and the Media Library adds a Capture Media launcher. Both open a Capture Media tab alongside Upload Files and Media Library, so accepted media can be selected and inserted normally.
* Video Post Publishing: Optionally publish accepted video and screen recordings through Video Share VOD.
* Flexible Embedding: Use the selected-app shortcode in admin workflows, posts, forms, paid-content and reaction-recording integrations.
* Modern Browser Capture: Uses standard browser media APIs without requiring a streaming server or additional end-user software.

= Quick setup and creator workspace =

Open Media Capture > Quick setup for enabled capture modes, Media Library integration, standalone WordPress destinations and review/direct publication presets. Preview shows the concrete changes; Save applies only those settings. Advanced settings and optional Video Share VOD, Picture Gallery, MicroPayments and comment-recording integrations are linked from the same screen. No plugin is installed or activated automatically.

Use `[videowhisper_creator_media]` for a signed-in creator workspace with file upload, webcam video, microphone audio, screen recording, webcam photos and screenshots. The enabled capture modes and existing recorder access policy still apply, and Media Library upload permission is required. Optional destinations use their native content models and permissions: video in Video Share VOD, images in Picture Gallery, audio downloads in MicroPayments. Standalone WordPress post destinations remain available when enabled.

Review is the default. Accepting a capture retains the original in Media Library; Save draft sends it to the selected native editor. In explicitly selected direct mode, accepting a capture can also save and publish when the destination is ready and the creator has native publication permission. File uploads still require the save button. Direct mode does not grant permissions, change prices or approve public samples.

A source has one durable destination. The first saved destination, title, description and publication mode remain attached to that attempt; retries check for the existing item without automatically creating or publishing again. An unfinished attempt remains available for manual review. Existing recorder shortcodes, editor capture and legacy VOD import settings retain their behavior. The new creator workspace does not invoke that legacy auto-import path.

The shared workspace accepts permitted video, audio and image files up to the smaller of 100 MB and the site's upload limit. WordPress and network file-type settings still apply. Images are checked before metadata generation. Originals are retained, and destination plugins manage their own copies. Media Library files and ordinary WordPress post media are not protected paid storage; review the destination's delivery and access configuration before selling private content.

= Browser Recorder = 
* Available from the WordPress dashboard and with a shortcode in posts, pages and custom workflows.
* Captures webcam video, microphone audio, screen recording, photo and screenshot media types.
* Presents device availability, permission guidance and a clear review step before a recording is accepted.
* Uploads accepted media to WordPress and makes it available in the Media Library.
* Integrates with [Video Share VOD](https://wordpress.org/plugins/video-share-vod/  "Video Share / Video On Demand") to publish captured video as custom video posts.
* Integrates with [MicroPayments - Paid Membership, Content, Subscriptions](https://wordpress.org/plugins/paid-membership/ "MicroPayments - Paid Membership, Content, Subscriptions") for recording workflows.
* Uses browser-based media capture and works with current supported browsers.

= How to Use the Recorder = 
Choose the enabled capture type in Settings or shortcode attributes. Allow the requested camera, microphone or screen permission, check the preview and start recording. Review the result, then accept it to save it to WordPress or discard it and try again. The browser supplies a compatible media format, and Video Share VOD can process accepted video when its integration is enabled.

M4A audio uses WordPress's standard audio MIME mapping. WordPress still checks the uploaded file, and a multisite network must permit the `m4a` extension. The plugin does not enable a blocked format or change network settings.

= WordPress Editor and Media Library Integration =

When Media Library integration is enabled, users with permission to upload files can capture and use media without leaving the WordPress workflow:

* Classic editor: **Capture Media** appears beside **Add Media**. It opens the standard WordPress media dialog directly on the **Capture Media** tab.
* Add Media dialog: **Capture Media** is available alongside **Upload Files** and **Media Library**. Choose any enabled capture format, accept the result, then use WordPress's normal insert control.
* Block editor: **Capture Media** is available from the editor menu. After choosing the captured attachment, it inserts an Image, Audio, Video or File block as appropriate.
* Media Library: **Capture Media** appears beside Add New. After accepting a capture, the new attachment is selected in the dialog; choose **Use captured media** to open it in the library.
* Post association: Captures made while editing an existing post or page are attached to that content when the user has permission to edit it.

The Capture Media tab only displays the formats enabled in Settings > Integrations: Webcam Video, Microphone Audio, Screen Capture, Webcam Photo and Screenshot. It also includes links to the plugin information and VideoWhisper developer assistance.

= Additional Editor Integrations =

All standard WordPress post and custom-post-type edit screens use the same Media Library integration automatically. Some plugins instead provide their own admin route and JavaScript editor. These can opt in from Settings > Integrations > Editor integration without a plugin-specific code integration.

Tutor LMS Course Builder at `admin.php?page=create-course` is an exception when the dedicated **VideoWhisper Video for Tutor LMS** addon is active: that addon owns the media frames and capture shortcuts automatically, so this generic integration yields to it. If the addon is not active, the generic opt-in remains available:

1. Enter the plugin page slug in **Additional admin editor pages**. For Tutor LMS without the dedicated addon, enter `create-course`.
2. Set **Content ID URL parameters** to the query parameter used by that editor. The default includes `post`, `post_id` and `course_id`, which covers Tutor LMS course editing.
3. The configured page must use WordPress's standard `wp.media()` dialog. Its existing media controls will then also show the Capture Media tab and receive the captured attachment through the normal selection flow.

For frontend content, use `[videowhisper_recorder]` on the intended page or form. This is an explicit frontend opt-in and continues to respect the recorder access settings; the plugin does not inject capture controls into arbitrary public pages.

= App choice and integrations =

Use `[videowhisper_recorder]` for the selected recorder app. The bundled browser recorder uses a local WordPress REST upload and creates a Media Library attachment. It is suitable for video-post and VOD source capture and exposes the `videowhisper-recorder:saved` browser event after a successful upload for custom post, paid-content and reaction-recording adapters. Its event result includes `metadata.attachmentId`, `metadata.attachment` (ID, title, MIME type and URL), and `metadata.mediaLibraryUrl` when an attachment was created. The `[videowhisper_html5recorder]` shortcode remains available for existing HTML5 Videochat workflows.

With the browser recorder selected, enable Video, Audio, Screen Capture, Photo and Screenshot buttons from Settings > Integrations. Use `mode="audio"`, `mode="screen"`, `mode="photo"` or `mode="screenshot"` to show one enabled type, `modes="video,audio"` for a subset, and `direct_preview="1"` to skip the introductory Continue screen.

The recorder adapts its camera presentation to landscape or portrait use, supports available camera and microphone switching, and provides a review step before upload.

Settings adapt to the selected recorder application. Select **HTML5 Videochat recorder (legacy)** when an existing Videochat workflow requires it.

= Server requirements =
Browser capture needs HTTPS and sufficient WordPress upload limits. Optional server-side video processing through an integration such as Video Share VOD requires FFmpeg.

= Recorder demo and browser compatibility =
* [Official Webcam Microphone Screen Recorder Demo](https://demo.videowhisper.com/webcam-microphone-screen-recorder/)

Note: Previous Flash recorder and functionality was removed as no longer supported by most browsers. Only HTML5 application and implemented features are supported.

= Human-readable recorder source and builds =

Build the included app with `npm ci` and `npm run build:wordpress` from [the recorder source](https://github.com/videowhisper/Webcam-Microphone-Screen-Recorder/tree/8c058e45bd3f7412cbe20994f2db9668e4482433). Copy the JavaScript and stylesheet from `packages/recorder-vanilla/dist-wordpress/`. The `recorder/build-manifest.json` records source inputs and asset hashes. WordPress supplies React and the JSX runtime.

= Recorder limits and installed extensions =

The included recorder provides repeatable recording and upload functionality with a five-minute video/audio limit, a one-minute screen-recording limit, one accepted item per recorder instance, and a 100 MB app ceiling. Capture requests use up to a 640-pixel webcam long edge, 1280 by 720 screen video and a 1280-pixel photo/screenshot long edge; browsers retain final control of captured resolution. Lower site and network upload limits still apply. Accepted recordings can be saved without a subscription or license activation; there is no trial expiry or lifetime recording quota.

Installed extensions can select a compatible local recorder app through the versioned `videowhisper_recorder_app_assets_v1` filter and observe `videowhisper_recorder_app_enqueued_v1`. The public contract and example are included in `recorder/EXTENSIONS.txt`. Invalid selections fall back to the bundled app. The content, upload and permission handlers remain owned by this plugin; an alternative app does not grant rights or bypass host limits. No private extension implementation or remote executable loader is included.

= Private audio and video workflow =

Use Add media, Review and Save in the optional shared creator workspace. Video and audio can use private originals when hosting is configured; photos and screenshots retain the native image workflow with an explicit standard-storage choice. Choose a title and content type, preview your accepted audio/video, save for native review, then set the price and audience in the destination editor. Review mode remains the default. Direct publishing still requires existing native permissions and a playback-ready source.

Private storage requires VIDEOWHISPER_PRIVATE_MEDIA_ROOT to name a readable, writable folder outside every public web root. The plugin rejects known public roots and keeps separate site/creator folders. Hosting must also ensure that no web-server alias exposes that folder. For recorder WebM, configure VIDEOWHISPER_FFMPEG_BINARY and VIDEOWHISPER_FFPROBE_BINARY as trusted local executables. A stream-copy remux supplies duration/seek metadata without transcoding. Missing preparation tools retain the original privately and block handoff until it can be prepared and reviewed.

Creators and authorized staff can preview private drafts using native read/edit permissions; this does not allow staff to claim another creator’s original. Draft review is excluded from playback history. Private delivery supports qualified local progressive media using current native item access on each GET/HEAD or byte-range request. Public samples and posters require their own separate, approved files. Existing public originals are not moved, removed or made private by enabling this feature. Private HLS, CDN/remote delivery, older-source migration and universal browser/codec support are not included. Files already received cannot be recalled.

= Legacy HTML5 recorder source =

The optional legacy recorder loads React from WordPress. Selecting Open legacy recorder contacts videowhisper.com, videowhispers.com and ateom.com to check the application license. These requests include the site origin, product, platform and version, plus normal browser request metadata such as IP address. The license parameters omit the page path, query and fragment. [Privacy](https://www.videowhisper.com/view.php?p=Privacy+Policy) and [terms](https://www.videowhisper.com/view.php?p=Terms+of+Use). See static/BUILD.txt for the pinned [source](https://github.com/videowhisper/Cam-Recorder-HTML5-Video-Audio/tree/e9365018ad064531e83fa9da546d8d337247bfb9/source), build adapter and reproduction steps. The default browser recorder is unchanged.

== Screenshots ==
1. Browser recorder: webcam video capture controls
2. HTML5 Videochat recorder: video recording
3. HTML5 Videochat recorder: audio recording
4. Creator media workspace with uploads, video/audio capture, webcam photos, screenshots and native content destinations.
5. Quick setup previews capture modes, Media Library and review/direct publishing choices before saving.
6. Unified creator media workspace supports uploads, video/audio recording, webcam photos and screenshots with separate private originals and preparation status.
7. Before saving explains current destination requirements and lets a creator check or retry the retained source after correcting settings.

== Frequently Asked Questions ==

= How do I use the optional Connect tab? =

This plugin works without a VideoWhisper account. Choose Email or use an existing verified Updater connection with your approval. After connecting, open Support to review an inquiry, Account to check the linked site and disconnect, Bonus to review a separate offer if available, or Downloads for Updater instructions. Connecting does not start a subscription. Optional site inventory is shared only when selected.

An email connection stores a masked contact label until disconnection. To request a code again, the original administrator can use Resend code once per minute for 15 minutes. The temporary retry record includes the address, registration name when needed and request type. The pending email remains until confirmation or restart. The connected Updater can supply its existing local contact and site account labels.


= What happens to media workflow data in a privacy request? =

Use WordPress Tools > Export Personal Data or Erase Personal Data. Exports include your site-local job and approval details without server paths, credentials, source tokens or other people’s content. Erasure minimizes redundant workflow titles/descriptions and actor references, revokes individual future-publishing approval and stops pending work. Minimal ownership/source references and necessary public-approval evidence remain. Physical originals, prepared media, native posts, prices, purchases and access grants are retained for separate native ownership and retention review.

Settings > Media workflow links to these tools and the privacy policy guide. Workflow details are kept by default. Administrators can review and enable minimization of finished-job details after 30, 90 or 365 days. Active jobs are excluded. A retained job cannot retry or recreate a publication; use its native item or retained original for further review.

= What does private media hosting require? =

The host must configure VIDEOWHISPER_PRIVATE_MEDIA_ROOT outside all public web roots and aliases. WebM preparation and video promotional generation require host-configured local FFmpeg and FFprobe executables. Durable jobs need WordPress cron or a hosting scheduler; the settings show an action notice when automatic WordPress cron is disabled. Server quotas, current creator permissions and native content access still apply. Existing public originals are not migrated by enabling private storage. Browser codec support varies; a native download remains available where appropriate.


= How do media approval and background preparation work? =

Open Settings > Media workflow to review approval modes. Existing plugin review settings remain effective until an administrator explicitly saves a shared mode. Recommended selected roles are administrators and editors. An administrator with user-management permission can approve a creator's future publishing and revoke that approval from the user's profile. Existing drafts are not automatically published. Native capabilities, seller/upload lists and content access rules still apply.

Private video/audio intake through the optional shared creator workspace is saved as a durable job. WordPress cron runs preparation; configure a hosting cron when automatic WordPress cron is disabled. Results and errors survive navigation. Check Preparation in the workspace, the native editor or Settings > Media workflow before retrying. Originals are retained. Interrupted native creation or public-copy approval may require manual review rather than repeated creation.

= Where do I report security bugs found in this plugin? =

Please report security bugs found in the source code of the Webcam Microphone Screen Recorder - Media Capture plugin through the [Patchstack Vulnerability Disclosure  Program](https://patchstack.com/database/vdp/5aa606db-3fe8-41b6-9ade-ce2cc9e1398e). The Patchstack team will assist you with verification, CVE assignment, and notify the developers of this plugin.

= How can I request support quickly from VideoWhisper? =

Open **Connect** in the plugin settings to register or sign in with an email code. The optional connection can prefill the site and product in support inquiries and open previous conversations.

VideoWhisper CRM is an optional external service for registration and account-linked support. The Connect screen opens without contacting the CRM before connection. Clicking **Load registration form** sends the product identifier to [VideoWhisper CRM](https://consult.videowhisper.com/) to retrieve the configured form. Submitting the form with consent sends the site URL, product identifier, contact name and email, and the answers you enter. Email code confirmation sends the code to the CRM. Optional support diagnostics are shown for review. An administrator can disconnect in Connect to end future status checks. See the [privacy policy](https://www.videowhisper.com/view.php?p=Privacy+Policy) and [terms of use](https://www.videowhisper.com/view.php?p=Terms+of+Use).

VideoWhisper may offer eligible sites time-limited access to separate services or add-ons. The offer shows its availability, duration and what happens at expiry before you accept. The service offer creates no paid subscription and does not install any add-on. The features included in this directory product continue after the offer ends.

* [WordPress support forum](https://wordpress.org/support/plugin/video-posts-webcam-recorder/)

== Changelog ==

= 3.8.13 =
* Load the legacy HTML5 recorder with WordPress React and Axios 1.22.0. Ask before starting the external license check, limit its URL to the site origin, check the bundled assets before loading and ignore obsolete scripts left by upgrades.

= 3.8.12 =
* Choose the eligible streaming account before accepting an optional trial bonus when the provider offers several accounts for this site.

= 3.8.11 =
* Start with a new contact or a connected Updater. Request an email code or enter an existing code in separate tabs.
* Move Media workflow into the active plugin menu and show registered post types instead of a site-wide reminder.

= 3.8.10 =
* Choose Email or an already connected Updater. Find support, account details, optional bonuses and downloads in separate tabs. Disconnect this plugin independently.
* Add a code resend option and remove the delayed connection reminder.

= 3.8.9 =
* Apply the recording access setting to legacy uploads, preserve existing recordings when filenames repeat, and hand off only successfully saved recordings.

= 3.8.8 =
* Safely display Recorder descriptions while preserving the generated audio and video players.

= 3.8.7 =
* Move the optional VideoWhisper support connection details to the FAQ.

= 3.8.6 =
* Use the shared recorder build with WordPress React and JSX.
* Save microphone-only WebM recordings as audio based on their media tracks.
* Verify the quick setup nonce before processing form values and preserve reviewed saves.

= 3.8.5 =
* Fix an initialization error when opening Capture Media before the Media Library frame is ready.

= 3.8.4 =
* Load the selected VideoWhisper CRM registration form on request in Connect.

= 3.8.3 =
* Load the shared built-in Connect client for email sign-in, registration and support.
* Use text links in the Connect reminder.

= 3.8.2 =
* Add optional Connect settings and delayed support reminders. The separately installed VideoWhisper CRM Connection companion provides consented support and trial offers.

= 3.8.1 =
* Refresh the HTML5 Videochat runtime using the maintained Vite build chain, preserving existing license checks and app behavior. Complete dependency audit: zero known findings on 2026-11-17.
* Load only actual JavaScript and CSS entries; preserve matching third-party notices.


= 3.8.0 =
* Check destination requirements before the first save attempt, retain originals when setup needs attention, and retry after correcting settings without re-creating uncertain earlier attempts.

= 3.7.0 =
* Added native WordPress privacy export/erasure, reviewed retention settings and stopped-job safeguards. Originals, native content and existing purchase/access records are retained.
* Replaced request-bound private WebM preparation with durable per-site background jobs. Creators can leave, return to status, and explicitly retry retained failures. Native handoffs retain their first destination and do not create or publish a second copy on replay.
* Added shared site approval modes and individual future-publishing approval with profile revocation. Native recording, upload and destination permissions still apply.
* Added compact preparation status with native editor links. App builds and Free/Pro asset substitution hooks remain unchanged.

= 3.6.0 =
* Unify Add media, Review and Save with compact Fomantic controls, video-first destinations and permission-checked audio/video review players.
* Add explicit private audio/video intake outside public roots and owner/site-scoped retained originals without public fallback.
* Remux recorder WebM with host-configured FFmpeg/FFprobe before handoff; retain and retry after a preparation failure.
* Add private-storage readiness to quick setup; retain native image/Gallery, publication and Free/Pro app contracts.


= 3.5.0 =
* Add a shared creator workspace for uploads, video, audio, webcam photos and screenshots, with native optional content destinations and standalone WordPress posts.
* Add reviewed quick setup presets, a default review workflow and explicit permission-checked direct publication for new creator-media attempts.
* Retain originals and one-source destination receipts so retries inspect the saved item instead of automatically creating or publishing another copy.
* Rebuild the shared Free recorder app from the documented canonical source and publish matching build metadata.

= 3.4.5 =
* Fixed valid M4A audio uploads by matching WordPress's canonical MIME mapping while retaining core file verification and exact network extension policy.
* No changes to recording sessions, ownership, video publishing or original recordings.

= 3.4.4 =
* Security: bind guest browser-recorder uploads and ownership checks to an HttpOnly browser-session cookie and prevent shared caching of recorder pages. Existing guest recording sessions must reload.
* Platform: requires WordPress 6.9 or newer and PHP 8.2 or newer.

= 3.4.2 =
* Added Capture Media integration for the classic editor, block editor and Media Library, including standard attachment selection and insertion.
* Added successful-upload attachment metadata for JavaScript integrations.
* Added opt-in support for plugin-owned admin editors that use the WordPress Media Library dialog.

= 3.4.1 =
* Moved bundled assets to `recorder`, without development source maps.
* Restored shared Media Library and Video Share VOD settings for the browser and legacy apps.
* Fixed the selected-app shortcode callback on current WordPress/PHP.

= 3.4.0 =
* Added bundled Webcam, Microphone & Screen Recorder as the default selected app.
* Added local WordPress REST upload, attachment metadata and browser recorder integration guidance.
* Kept HTML5 Videochat selectable as a legacy app with its legacy-only settings.

= 3.3.17 =
* Moved screenshots to SVN assets and updated WordPress.org support metadata.

= 3.3 = 
* Cleaned up legacy features
* Code improvements
* PHP8 support
* Screen recording

= 3.2 =
* Integrates Media Library to add the recordings
* Access recorder from backend

= 3.1 =
* Integrates HTML Recorder based on HTML5 Videochat app

= 2.6 =
* Vimeo player synchronized recordings with [videowhisper_recorder vimeo_sync="video-id"]

= 2.4 =
* Recorder app has ability to pause, resume - useful for sync with playback of another video

= 1.98 =
* VideoWhisper Video Recorder 1.98
* Youtube player synchronised recordings with [videowhisper_recorder youtube_sync="video-id"]

= 1.92 =
* VideoWhisper Video Recorder 1.92
* Video Container configuration

= 1.85.1 =
* VideoShareVOD integration for advanced video management and playback
* [videowhisper_recorder] Shortcoder

= 1.55 =
* Integrates VideoWhisper Video Recorder 1.55
* HTML5 playback support (if conversion is possible)
* Import previous recording in posts

= 1.45.4 =
* Support stream names with spaces fix

= 1.45.3 =
* Folder location fix (from videoposts to

= 1.45.2 =
* Shortcodes for code reliability
* Support for JwPlayer Plugin http://wordpress.org/extend/plugins/jw-player-plugin-for-wordpress/
* More settings

= 1.45 =
* First release
* Integrates VideoWhisper Video Recorder 1.45
* Record and embed video when writing post
* Settings
* Recordings list to delete recording files (if folder is accessible)

== Upgrade Notice ==

= 3.7.0 =
Durable media preparation and creator approval. Review hosting cron and media approval settings before enabling the new workflows.

= 3.5.0 =
New creator-media destinations default to review. Preview quick setup before saving; direct publication requires the explicit setting and native permission. Existing recorder shortcodes and media are retained.
