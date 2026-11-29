/* global jQuery, wp, vwMediaCapture, VideoWhisperRecorder */
( function( $, settings ) {
	'use strict';

	if ( ! settings || ! settings.configs || ! window.wp || ! wp.media ) {
		return;
	}

	var captureMode = 'vw-capture';

	function escapeHtml( value ) {
		return $( '<div />' ).text( value || '' ).html();
	}

	function currentPostId( fallback ) {
		var value = parseInt( $( '#post_ID' ).val(), 10 );
		return value || fallback || 0;
	}

	function captureIcon( mode ) {
		if ( 'audio' === mode ) {
			return 'dashicons-microphone';
		}
		if ( 'screen' === mode || 'screen-microphone' === mode || 'screenshot' === mode ) {
			return 'dashicons-desktop';
		}
		return 'dashicons-camera';
	}

	function captureAttachmentId( result ) {
		var metadata = result && result.metadata ? result.metadata : {};
		var attachment = metadata.attachment || {};
		var serverMediaId = result && result.serverMediaId ? String( result.serverMediaId ).split( '.', 1 )[ 0 ] : 0;
		return parseInt( metadata.attachmentId || attachment.id || serverMediaId, 10 ) || 0;
	}

	function displayCapturedNotice( frame ) {
		window.setTimeout( function() {
			frame.$( '.media-frame-content' ).prepend(
				'<div class="notice notice-success inline vw-media-capture__notice"><p>' + escapeHtml( settings.capturedMessage ) + '</p></div>'
			);
		}, 0 );
	}

	function selectCapturedAttachment( frame, result ) {
		var attachmentId = captureAttachmentId( result );
		if ( ! attachmentId ) {
			return;
		}

		wp.media.attachment( attachmentId ).fetch().always( function() {
			var attachment = wp.media.attachment( attachmentId );
			var state = frame.state();
			var selection = state && state.get ? state.get( 'selection' ) : null;
			if ( selection ) {
				selection.reset( [ attachment ] );
				selection.trigger( 'selection:toggle', selection );
			}
			frame.content.mode( 'browse' );
			frame.trigger( 'selection:toggle' );
			displayCapturedNotice( frame );
		} );
	}

	var CaptureView = wp.media.View.extend( {
		className: 'vw-media-capture',

		events: {
			'click [data-vw-capture-mode]': 'startCapture'
		},

		initialize: function( options ) {
			this.controller = options.controller;
			this.recorder = null;
		},

		render: function() {
			var choices = '';
			$.each( settings.configs, function( mode ) {
				var label = settings.modes[ mode ] || mode;
				choices += '<button type="button" class="button button-secondary vw-media-capture__choice" data-vw-capture-mode="' + escapeHtml( mode ) + '">';
				choices += '<span class="dashicons ' + captureIcon( mode ) + '" aria-hidden="true"></span>' + escapeHtml( label ) + '</button>';
			} );

			this.$el.html(
				'<h2>' + escapeHtml( settings.captureTitle ) + '</h2>' +
				'<p>' + escapeHtml( settings.chooseFormat ) + '</p>' +
				'<div class="vw-media-capture__choices">' + choices + '</div>' +
				'<div class="vw-media-capture__recorder" aria-live="polite"></div>' +
				'<p class="vw-media-capture__footer">' + escapeHtml( settings.featureProvidedBy ) + ' <a href="' + escapeHtml( settings.pluginUrl ) + '" target="_blank" rel="noopener noreferrer"><strong>' + escapeHtml( settings.pluginName ) + '</strong></a> ' +
				escapeHtml( settings.assistancePrefix ) + ' <a href="' + escapeHtml( settings.contactUrl ) + '" target="_blank" rel="noopener noreferrer">' + escapeHtml( settings.contactText ) + '</a>.</p>'
			);
			return this;
		},

		startCapture: function( event ) {
			event.preventDefault();
			var mode = $( event.currentTarget ).data( 'vw-capture-mode' );
			var config = $.extend( true, {}, settings.configs[ mode ] || {} );
			var target = this.$( '.vw-media-capture__recorder' ).empty().get( 0 );
			var view = this;
			var completed = false;
			var onCaptured = function( result ) {
				if ( completed || ! captureAttachmentId( result ) ) {
					return;
				}
				completed = true;
				selectCapturedAttachment( view.controller, result );
			};
			if ( ! target || ! config.mode || ! window.VideoWhisperRecorder ) {
				return;
			}

			if ( this.recorder && this.recorder.unmount ) {
				this.recorder.unmount();
			}
			config.target = target;
			config.renderMode = 'container';
			config.ui = config.ui || {};
			config.ui.skipPreparation = true;
			config.upload = config.upload || {};
			config.upload.metadata = config.upload.metadata || {};
			config.upload.metadata.postId = currentPostId( config.upload.metadata.postId );
			config.completion = { mode: 'stay-open' };
			config.callbacks = {
				onSaved: onCaptured
			};
			$( target ).off( 'videowhisper-recorder:saved.vwMediaCapture' ).on( 'videowhisper-recorder:saved.vwMediaCapture', function( captureEvent ) {
				onCaptured( captureEvent.originalEvent ? captureEvent.originalEvent.detail : captureEvent.detail );
			} );
			this.recorder = window.VideoWhisperRecorder.mount( config );
		},

		remove: function() {
			if ( this.recorder && this.recorder.unmount ) {
				this.recorder.unmount();
			}
			return wp.media.View.prototype.remove.apply( this, arguments );
		}
	} );

	function enhanceFrame( frame, context ) {
		if ( ! frame || frame.vwCaptureInstalled ) {
			return frame;
		}
		frame.vwCaptureInstalled = true;
		frame.vwCaptureContext = context || frame.vwCaptureContext || 'editor';

		frame.on( 'router:render:browse', function( router ) {
			if ( ! router ) {
				return;
			}
			router.set( {
				'vw-capture': {
					text: settings.captureTitle,
					priority: 30
				}
			} );
		} );
		frame.on( 'content:create:' + captureMode, function( content ) {
			content.view = new CaptureView( { controller: frame } );
		} );
		frame.on( 'content:deactivate:' + captureMode, function() {
			var view = frame.content.get();
			if ( view && view.remove ) {
				view.remove();
			}
		} );

		if ( frame.router && frame.router.get() ) {
			frame.router.render();
		}
		return frame;
	}

	function activateCapture( frame ) {
		enhanceFrame( frame );
		frame.content.mode( captureMode );
	}

	function findEditorFrame( editorId ) {
		if ( wp.media.frames && wp.media.frames[ editorId ] ) {
			return wp.media.frames[ editorId ];
		}
		return wp.media.frame || null;
	}

	function openClassicEditorCapture( editorId ) {
		var addMedia = $( '.insert-media[data-editor="' + editorId + '"]' ).first();
		if ( ! addMedia.length ) {
			return;
		}
		addMedia.trigger( 'click' );
		window.setTimeout( function() {
			var frame = findEditorFrame( editorId );
			if ( frame ) {
				frame.vwCaptureContext = 'editor';
				activateCapture( frame );
			}
		}, 0 );
	}

	function insertBlockAttachment( attachment ) {
		if ( ! wp.blocks || ! wp.data || ! wp.data.dispatch || ! attachment ) {
			return;
		}
		var attributes = attachment.toJSON ? attachment.toJSON() : attachment;
		var mimeType = attributes.mime || attributes.mime_type || '';
		var blockName = 'core/file';
		var blockAttributes = { id: attributes.id, href: attributes.url };
		if ( 0 === mimeType.indexOf( 'image/' ) ) {
			blockName = 'core/image';
			blockAttributes = { id: attributes.id, url: attributes.url, alt: attributes.alt || '' };
		} else if ( 0 === mimeType.indexOf( 'audio/' ) ) {
			blockName = 'core/audio';
			blockAttributes = { id: attributes.id, src: attributes.url };
		} else if ( 0 === mimeType.indexOf( 'video/' ) ) {
			blockName = 'core/video';
			blockAttributes = { id: attributes.id, src: attributes.url };
		}
		wp.data.dispatch( 'core/block-editor' ).insertBlocks( wp.blocks.createBlock( blockName, blockAttributes ) );
	}

	function openBlockEditorCapture() {
		var frame = wp.media( {
			title: settings.captureTitle,
			button: { text: settings.insertMedia },
			multiple: false
		} );
		frame.vwCaptureContext = 'block-editor';
		enhanceFrame( frame, 'block-editor' );
		frame.on( 'select', function() {
			var selection = frame.state().get( 'selection' );
			var attachment = selection && selection.first ? selection.first() : null;
			if ( attachment ) {
				insertBlockAttachment( attachment );
			}
		} );
		frame.open();
		activateCapture( frame );
	}

	function openMediaLibraryCapture() {
		var frame = wp.media( {
			title: settings.captureTitle,
			button: { text: settings.useCapturedMedia },
			multiple: false
		} );
		frame.vwCaptureContext = 'library';
		enhanceFrame( frame, 'library' );
		frame.on( 'select', function() {
			var selection = frame.state().get( 'selection' );
			var attachment = selection && selection.first ? selection.first() : null;
			if ( attachment ) {
				frame.close();
				window.location.assign( settings.libraryUrl + '?item=' + attachment.id );
			}
		} );
		frame.open();
		activateCapture( frame );
	}

	function enhanceKnownFrames() {
		if ( wp.media.frames ) {
			$.each( wp.media.frames, function( key, frame ) {
				enhanceFrame( frame );
			} );
		}
		if ( wp.media.frame ) {
			enhanceFrame( wp.media.frame );
		}
	}

	function wrapMediaFactory() {
		var originalMedia = wp.media;
		var property;
		if ( 'function' !== typeof originalMedia || originalMedia.vwMediaCaptureWrapped ) {
			return;
		}

		function mediaFactory() {
			var frame = originalMedia.apply( this, arguments );
			enhanceFrame( frame );
			return frame;
		}

		for ( property in originalMedia ) {
			if ( Object.prototype.hasOwnProperty.call( originalMedia, property ) ) {
				mediaFactory[ property ] = originalMedia[ property ];
			}
		}
		mediaFactory.vwMediaCaptureWrapped = true;
		wp.media = mediaFactory;
	}

	function registerBlockEditorMenuItem() {
		if ( ! wp.plugins || ! wp.plugins.registerPlugin || ! wp.editPost || ! wp.editPost.PluginMoreMenuItem || ! wp.element ) {
			return;
		}
		wp.plugins.registerPlugin( 'vw-media-capture', {
			render: function() {
				return wp.element.createElement(
					wp.editPost.PluginMoreMenuItem,
					{ icon: 'camera', onClick: openBlockEditorCapture },
					settings.captureButtonLabel
				);
			}
		} );
	}

	wrapMediaFactory();

	$( function() {
		$( document ).on( 'click', '.insert-media', function() {
			window.setTimeout( enhanceKnownFrames, 0 );
		} );
		$( document ).on( 'click', '.vw-capture-media-button', function( event ) {
			event.preventDefault();
			openClassicEditorCapture( $( this ).data( 'editor' ) || 'content' );
		} );

		if ( $( 'body' ).hasClass( 'upload-php' ) && ! $( '.vw-capture-media-library-button' ).length ) {
			var button = $( '<button type="button" class="page-title-action vw-capture-media-library-button"><span class="dashicons dashicons-camera" aria-hidden="true"></span>' + escapeHtml( settings.captureButtonLabel ) + '</button>' );
			$( '.wrap > .page-title-action, .wrap > h1 + .page-title-action' ).first().after( button );
			button.on( 'click', openMediaLibraryCapture );
		}

		registerBlockEditorMenuItem();
		enhanceKnownFrames();
		window.setTimeout( enhanceKnownFrames, 250 );
	} );
} )( jQuery, window.vwMediaCapture );
