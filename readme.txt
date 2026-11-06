=== Webcam Microphone Screen Recorder - Media Capture ===
Contributors: videowhisper
Author: VideoWhisper.com
Author URI: https://videowhisper.com
Plugin Name: Webcam Microphone Screen Recorder - Media Capture
Plugin URI: https://demo.videowhisper.com/webcam-microphone-screen-recorder/
Donate link: https://site2stream.com/video/
License: GPLv2
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Tags: screen recorder, video recorder, audio recorder, record video, media capture
Requires at least: 6.9
Requires PHP: 8.2
Tested up to: 7.1
Stable tag: trunk

Record webcam, microphone, and screen capture in WordPress; save media to the Media Library and optionally publish on Video Share VOD.

== Description ==

For guest visitors, this plugin sets an essential HttpOnly browser-session cookie on frontend visits to protect recording sessions. Guest recording requires cookies, and recording pages should not be served from a shared cache.

Create video, audio, screen recordings, photos and screenshots directly in WordPress. Authors and administrators can preview, record, review and upload browser-captured media to the Media Library, then use it in posts or publish video through Video Share VOD.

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

= Recommended Hosting =
Although recording does not involve special hosting requirements (except ability to upload the HTML5 recorded files), processing the videos server side with VideoShareVOD or similar plugins requires FFmpeg. 
[VideoShareVOD FFmpeg Hosting](https://videosharevod.com/hosting/  "VideoShareVOD FFmpeg Hosting") 

= Technical Clarifications / Support =
* [Official Webcam Microphone Screen Recorder Demo](https://demo.videowhisper.com/webcam-microphone-screen-recorder/)
* [Contact VideoWhisper](https://consult.videowhisper.com/?department=Setup)

Note: Previous Flash recorder and functionality was removed as no longer supported by most browsers. Only HTML5 application and implemented features are supported.

= Human-readable recorder source and builds =

The bundled app is built from [the public recorder source](https://github.com/videowhisper/Webcam-Microphone-Screen-Recorder/tree/4ff2216f67972573f2a42e0f58b773a18d806ad3). It includes the dependency lock and build tools. From that revision run `npm ci`, `npm run typecheck` and `npm run build`; copy the browser IIFE and stylesheet as documented in `recorder/BUILD.txt`. The package's `recorder/build-manifest.json` records the exact source fingerprint, immutable revision, production transform and asset checksums. The public export contains the independently usable included app and no private extension implementation.

= Recorder limits and installed extensions =

The included recorder provides repeatable recording and upload functionality with a five-minute video/audio limit, a one-minute screen-recording limit, one accepted item per recorder instance, and a 100 MB app ceiling. Capture requests use up to a 640-pixel webcam long edge, 1280 by 720 screen video and a 1280-pixel photo/screenshot long edge; browsers retain final control of captured resolution. Lower site and network upload limits still apply. Accepted recordings can be saved without a subscription or license activation; there is no trial expiry or lifetime recording quota.

Installed extensions can select a compatible local recorder app through the versioned `videowhisper_recorder_app_assets_v1` filter and observe `videowhisper_recorder_app_enqueued_v1`. The public contract and example are included in `recorder/EXTENSIONS.txt`. Invalid selections fall back to the bundled app. The content, upload and permission handlers remain owned by this plugin; an alternative app does not grant rights or bypass host limits. No private extension implementation or remote executable loader is included.

== Screenshots ==
1. Browser recorder: webcam video capture controls
2. HTML5 Videochat recorder: video recording
3. HTML5 Videochat recorder: audio recording
4. Creator media workspace with uploads, video/audio capture, webcam photos, screenshots and native content destinations.
5. Quick setup previews capture modes, Media Library and review/direct publishing choices before saving.

== Frequently Asked Questions ==
= Where do I report security bugs found in this plugin? =

Please report security bugs found in the source code of the Webcam Microphone Screen Recorder - Media Capture plugin through the [Patchstack Vulnerability Disclosure  Program](https://patchstack.com/database/vdp/5aa606db-3fe8-41b6-9ade-ce2cc9e1398e). The Patchstack team will assist you with verification, CVE assignment, and notify the developers of this plugin.


== Changelog ==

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

= 3.5.0 =
New creator-media destinations default to review. Preview quick setup before saving; direct publication requires the explicit setting and native permission. Existing recorder shortcodes and media are retained.
