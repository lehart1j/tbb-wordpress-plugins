/**
 * TBB Page Popups - Frontend JavaScript
 */

(function($) {
    'use strict';
    
    var TBBPopups = {
        
        /**
         * Initialize
         */
        init: function() {
            this.showPopup();
            this.bindEvents();
            this.trackVideo();
        },
        
        /**
         * Show popup with delay (only for auto-show popups)
         */
        showPopup: function() {
            // Show auto-show popups after 1 second delay
            setTimeout(function() {
                $('.tbb-popup-overlay[data-auto-show="1"]').addClass('active');
            }, 1000);
        },
        
        /**
         * Bind events
         */
        bindEvents: function() {
            var self = this;
            
            // Trigger button/link click (for shortcode triggers)
            $(document).on('click', '[data-tbb-popup-trigger]', function(e) {
                e.preventDefault();
                var popupId = $(this).data('tbb-popup-trigger');
                var $popup = $('#tbb-popup-' + popupId);
                if ($popup.length) {
                    $popup.addClass('active');
                }
            });
            
            // Close button click
            $(document).on('click', '.tbb-popup-close', function(e) {
                e.preventDefault();
                var $popup = $(this).closest('.tbb-popup-overlay');
                self.closePopup($popup);
            });
            
            // Overlay click (close on background click)
            $(document).on('click', '.tbb-popup-overlay', function(e) {
                if ($(e.target).hasClass('tbb-popup-overlay')) {
                    self.closePopup($(this));
                }
            });
            
            // ESC key to close
            $(document).on('keydown', function(e) {
                if (e.key === 'Escape' || e.keyCode === 27) {
                    var $popup = $('.tbb-popup-overlay.active');
                    if ($popup.length) {
                        self.closePopup($popup);
                    }
                }
            });
            
            // Checkbox change - only save if checked
            $(document).on('change', '.tbb-dont-show-checkbox', function() {
                var $popup = $(this).closest('.tbb-popup-overlay');
                var popupId = $popup.data('popup-id');
                var dontShow = $(this).is(':checked');
                
                // Only save preference if user checks the box
                if (dontShow) {
                    self.savePreference(popupId, dontShow);
                }
            });
        },
        
        /**
         * Close popup
         */
        closePopup: function($popup) {
            $popup.removeClass('active');
            
            // Remove from DOM after animation
            setTimeout(function() {
                $popup.remove();
            }, 300);
        },
        
        /**
         * Save user preference
         */
        savePreference: function(popupId, dontShow) {
            $.ajax({
                url: tbbPopups.ajaxurl,
                type: 'POST',
                data: {
                    action: 'tbb_save_popup_preference',
                    nonce: tbbPopups.nonce,
                    popup_id: popupId,
                    dont_show: dontShow ? 1 : 0
                },
                success: function(response) {
                    if (response.success) {
                        console.log('Popup preference saved');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error saving preference:', error);
                }
            });
        },
        
        /**
         * Track video watching
         */
        trackVideo: function() {
            var self = this;
            
            $('.tbb-popup-overlay').each(function() {
                var $popup = $(this);
                var hasVideo = $popup.data('has-video') === 1 || $popup.data('has-video') === '1';
                
                if (!hasVideo) {
                    return;
                }
                
                var popupId = $popup.data('popup-id');
                var $videoContainer = $popup.find('.tbb-popup-video');
                
                // Check for different video players
                self.detectVideoPlayer($videoContainer, popupId, $popup);
            });
        },
        
        /**
         * Detect and track video player
         */
        detectVideoPlayer: function($container, popupId, $popup) {
            var self = this;
            var videoTracked = false;
            
            // Check for HTML5 video
            var $html5Video = $container.find('video');
            if ($html5Video.length) {
                $html5Video.on('ended', function() {
                    if (!videoTracked) {
                        videoTracked = true;
                        self.markVideoWatched(popupId, $popup);
                    }
                });
                return;
            }
            
            // Check for YouTube iframe (from shortcode)
            var $youtubeIframe = $container.find('iframe[src*="youtube.com"], iframe[src*="youtu.be"]');
            if ($youtubeIframe.length) {
                self.trackYouTubeVideo($youtubeIframe, popupId, $popup, function() {
                    if (!videoTracked) {
                        videoTracked = true;
                        self.markVideoWatched(popupId, $popup);
                    }
                });
                return;
            }
            
            // Check for Vimeo iframe
            var $vimeoIframe = $container.find('iframe[src*="vimeo.com"]');
            if ($vimeoIframe.length) {
                self.trackVimeoVideo($vimeoIframe, popupId, $popup, function() {
                    if (!videoTracked) {
                        videoTracked = true;
                        self.markVideoWatched(popupId, $popup);
                    }
                });
                return;
            }
            
            // For other video players (like Presto Player), use a timeout as fallback
            // Assume video is "watched" after 30 seconds of popup being open
            setTimeout(function() {
                if ($popup.hasClass('active') && !videoTracked) {
                    videoTracked = true;
                    self.markVideoWatched(popupId, $popup);
                }
            }, 30000); // 30 seconds
        },
        
        /**
         * Track YouTube video
         */
        trackYouTubeVideo: function($iframe, popupId, $popup, callback) {
            // Enable YouTube API
            var src = $iframe.attr('src');
            if (src.indexOf('enablejsapi=1') === -1) {
                if (src.indexOf('?') > -1) {
                    src += '&enablejsapi=1';
                } else {
                    src += '?enablejsapi=1';
                }
                $iframe.attr('src', src);
            }
            
            // Use YouTube API if available
            if (typeof YT !== 'undefined' && YT.Player) {
                var player = new YT.Player($iframe[0], {
                    events: {
                        'onStateChange': function(event) {
                            // 0 = ended
                            if (event.data === 0) {
                                callback();
                            }
                        }
                    }
                });
            } else {
                // Fallback: assume watched after 2 minutes
                setTimeout(function() {
                    if ($popup.hasClass('active')) {
                        callback();
                    }
                }, 120000);
            }
        },
        
        /**
         * Track Vimeo video
         */
        trackVimeoVideo: function($iframe, popupId, $popup, callback) {
            // Use Vimeo API if available
            if (typeof Vimeo !== 'undefined' && Vimeo.Player) {
                var player = new Vimeo.Player($iframe[0]);
                player.on('ended', function() {
                    callback();
                });
            } else {
                // Fallback: assume watched after 2 minutes
                setTimeout(function() {
                    if ($popup.hasClass('active')) {
                        callback();
                    }
                }, 120000);
            }
        },
        
        /**
         * Mark video as watched
         */
        markVideoWatched: function(popupId, $popup) {
            console.log('Video watched completely for popup:', popupId);
            
            $.ajax({
                url: tbbPopups.ajaxurl,
                type: 'POST',
                data: {
                    action: 'tbb_video_watched',
                    nonce: tbbPopups.nonce,
                    popup_id: popupId
                },
                success: function(response) {
                    if (response.success) {
                        console.log('Video watched status saved');
                        // Auto-close popup after video is watched
                        setTimeout(function() {
                            $popup.removeClass('active');
                            setTimeout(function() {
                                $popup.remove();
                            }, 300);
                        }, 2000); // Close after 2 seconds
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error saving video watched status:', error);
                }
            });
        }
    };
    
    // Initialize when document is ready
    $(document).ready(function() {
        // Debug: Log all popups on page
        var popupCount = $('.tbb-popup-overlay').length;
        console.log('TBB Popups found:', popupCount);
        $('.tbb-popup-overlay').each(function() {
            console.log('Popup ID:', $(this).data('popup-id'), 'Auto-show:', $(this).data('auto-show'));
        });
        
        TBBPopups.init();
    });
    
})(jQuery);

