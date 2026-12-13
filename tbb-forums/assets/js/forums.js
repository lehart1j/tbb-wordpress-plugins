/**
 * TBB Forums JavaScript
 * Handles AJAX form submission and interactions
 */

(function($) {
    'use strict';
    
    $(document).ready(function() {
        
        /**
         * Modal Management
         */
        // Open new post modal
        $('#tbb-new-post-btn').on('click', function() {
            $('#tbb-new-post-modal').fadeIn(300);
            $('body').css('overflow', 'hidden');
        });
        
        // Close modal (using event delegation for dynamically added modals)
        $(document).on('click', '.tbb-modal-close, .tbb-modal-overlay', function() {
            $('.tbb-modal').fadeOut(300);
            $('body').css('overflow', 'auto');
        });
        
        // Close modal on ESC key
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape' && $('.tbb-modal').is(':visible')) {
                $('.tbb-modal').fadeOut(300);
                $('body').css('overflow', 'auto');
            }
        });
        
        /**
         * Handle new forum post submission via AJAX
         */
        $(document).on('submit', '#tbb-forum-new-post', function(e) {
            e.preventDefault();
            
            var $form = $(this);
            var $submitBtn = $form.find('.forum-submit-btn');
            var $message = $form.find('.forum-message');
            var originalBtnText = $submitBtn.text();
            
            // Get nonce from the form
            var nonce = $form.find('#tbb_forum_nonce').val();
            
            // Disable submit button
            $submitBtn.prop('disabled', true).text(tbbForums.strings.posting);
            $message.hide().removeClass('success error');
            
            // Prepare form data
            var formData = {
                action: 'tbb_submit_forum_post',
                tbb_forum_nonce: nonce,
                forum_id: $form.find('input[name="forum_id"]').val(),
                post_title: $form.find('input[name="post_title"]').val(),
                post_content: $form.find('textarea[name="post_content"]').val()
            };
            
            // Clear form changed flag before submitting
            formChanged = false;
            
            // Submit via AJAX
            $.ajax({
                url: tbbForums.ajaxurl,
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        // Show success message
                        $message
                            .addClass('success')
                            .html(response.data.message)
                            .fadeIn();
                        
                        // Clear form
                        $form.find('input[type="text"], textarea').val('');
                        
                        // Close modal and reload page after 1 second
                        setTimeout(function() {
                            $('.tbb-modal').fadeOut(300);
                            $('body').css('overflow', 'auto');
                            formChanged = false; // Ensure flag is reset
                            if (response.data.reload || response.data.redirect) {
                                window.location.href = response.data.redirect || window.location.href;
                            } else {
                                location.reload();
                            }
                        }, 1000);
                    } else {
                        // Show error message
                        $message
                            .addClass('error')
                            .html(response.data.message || tbbForums.strings.error)
                            .fadeIn();
                        
                        // Re-enable submit button
                        $submitBtn.prop('disabled', false).text(originalBtnText);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Forum post error:', error);
                    console.error('Response:', xhr.responseText);
                    $message
                        .addClass('error')
                        .html(tbbForums.strings.error)
                        .fadeIn();
                    
                    // Re-enable submit button
                    $submitBtn.prop('disabled', false).text(originalBtnText);
                }
            });
        });
        
        /**
         * Auto-resize textarea as user types
         */
        $('textarea#post_content').on('input', function() {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
        });
        
        /**
         * Character counter for title
         */
        $('input#post_title').on('input', function() {
            var maxLength = $(this).attr('maxlength');
            var currentLength = $(this).val().length;
            var remaining = maxLength - currentLength;
            
            // Create counter if it doesn't exist
            if (!$(this).next('.char-counter').length) {
                $(this).after('<div class="char-counter"></div>');
            }
            
            $(this).next('.char-counter').text(remaining + ' characters remaining');
            
            if (remaining < 20) {
                $(this).next('.char-counter').css('color', '#d32f2f');
            } else {
                $(this).next('.char-counter').css('color', '#666');
            }
        });
        
        /**
         * Smooth scroll to comment form
         */
        $('.forum-post-item').on('click', 'a[href*="#respond"]', function(e) {
            e.preventDefault();
            $('html, body').animate({
                scrollTop: $('#respond').offset().top - 100
            }, 800);
        });
        
        /**
         * Confirm before leaving page if form has content
         */
        var formChanged = false;
        $(document).on('change input', '#tbb-new-post-modal input, #tbb-new-post-modal textarea', function() {
            formChanged = true;
        });
        
        // Reset flag when modal closes
        $(document).on('click', '.tbb-modal-close, .tbb-modal-overlay', function() {
            formChanged = false;
        });
        
        $(window).on('beforeunload', function(e) {
            if (formChanged && $('#tbb-new-post-modal').is(':visible')) {
                var message = 'You have unsaved changes. Are you sure you want to leave?';
                e.returnValue = message;
                return message;
            }
        });
        
        /**
         * Admin: Close/Open Replies
         */
        $(document).on('click', '.admin-close-btn', function() {
            var $btn = $(this);
            var postId = $btn.data('post-id');
            var action = $btn.data('action');
            
            if (!confirm(action === 'close' ? 'Close replies for this discussion?' : 'Re-open replies for this discussion?')) {
                return;
            }
            
            var originalText = $btn.text();
            $btn.prop('disabled', true).text('Processing...');
            
            // Debug log
            console.log('Close button clicked', {
                postId: postId,
                action: action,
                nonce: tbbForums.nonce
            });
            
            $.ajax({
                url: tbbForums.ajaxurl,
                type: 'POST',
                data: {
                    action: 'tbb_admin_toggle_comments',
                    nonce: tbbForums.nonce,
                    post_id: postId,
                    comment_action: action
                },
                dataType: 'json',
                success: function(response) {
                    console.log('Toggle response:', response);
                    console.log('Full response data:', JSON.stringify(response, null, 2));
                    if (response.success) {
                        location.reload();
                    } else {
                        var errorMsg = 'Error: ' + (response.data.message || 'Unknown error');
                        if (response.data.expected) {
                            errorMsg += '\nExpected: ' + response.data.expected;
                        }
                        if (response.data.actual) {
                            errorMsg += '\nActual: ' + response.data.actual;
                        }
                        alert(errorMsg);
                        $btn.prop('disabled', false).text(originalText);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Toggle error:', error);
                    console.error('Response:', xhr.responseText);
                    alert('An error occurred. Please try again.');
                    $btn.prop('disabled', false).text(originalText);
                }
            });
        });
        
        /**
         * Admin: Delete Post
         */
        $(document).on('click', '.admin-delete-btn', function() {
            var $btn = $(this);
            var postId = $btn.data('post-id');
            
            if (!confirm('Are you sure you want to delete this discussion? This action cannot be undone!')) {
                return;
            }
            
            var originalText = $btn.text();
            $btn.prop('disabled', true).text('Deleting...');
            
            $.ajax({
                url: tbbForums.ajaxurl,
                type: 'POST',
                data: {
                    action: 'tbb_admin_delete_post',
                    nonce: tbbForums.nonce,
                    post_id: postId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        window.location.href = response.data.redirect;
                    } else {
                        alert(response.data.message || 'An error occurred');
                        $btn.prop('disabled', false).text(originalText);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Delete error:', error);
                    console.error('Response:', xhr.responseText);
                    alert('An error occurred. Please try again.');
                    $btn.prop('disabled', false).text(originalText);
                }
            });
        });
        
        /**
         * Admin: Delete Comment
         */
        $(document).on('click', '.admin-delete-comment-btn', function() {
            var $btn = $(this);
            var commentId = $btn.data('comment-id');
            
            if (!confirm('Are you sure you want to delete this comment? This action cannot be undone!')) {
                return;
            }
            
            var originalText = $btn.text();
            $btn.prop('disabled', true).text('Deleting...');
            
            $.ajax({
                url: tbbForums.ajaxurl,
                type: 'POST',
                data: {
                    action: 'tbb_admin_delete_comment',
                    nonce: tbbForums.nonce,
                    comment_id: commentId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        // Remove the comment from the DOM with a fade effect
                        $btn.closest('.forum-reply-item').fadeOut(300, function() {
                            $(this).remove();
                            // Update reply count
                            var $replyCount = $('.forum-replies-section h3');
                            var countText = $replyCount.text();
                            var currentCount = parseInt(countText.match(/\d+/)[0]);
                            var newCount = Math.max(0, currentCount - 1);
                            $replyCount.text($replyCount.text().replace(/\d+/, newCount));
                            
                            // Show "no replies" message if this was the last comment
                            if (newCount === 0 && $('.forum-replies-list li').length === 0) {
                                $('.forum-replies-list').after('<p style="text-align: center; color: #999; padding: 30px 0;">No replies yet. Be the first to reply!</p>');
                            }
                        });
                    } else {
                        alert(response.data.message || 'An error occurred');
                        $btn.prop('disabled', false).text(originalText);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Delete comment error:', error);
                    console.error('Response:', xhr.responseText);
                    alert('An error occurred. Please try again.');
                    $btn.prop('disabled', false).text(originalText);
                }
            });
        });
        
        /**
         * Admin: Merge Post - Open Modal
         */
        $(document).on('click', '.admin-merge-btn', function() {
            var $btn = $(this);
            var postId = $btn.data('post-id');
            var forumId = $btn.data('forum-id');
            
            // Load other posts in this forum
            $.ajax({
                url: tbbForums.ajaxurl,
                type: 'POST',
                data: {
                    action: 'tbb_get_mergeable_posts',
                    nonce: tbbForums.nonce,
                    post_id: postId,
                    forum_id: forumId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showMergeModal(postId, response.data.posts);
                    } else {
                        alert(response.data.message || 'No other posts available to merge with');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Merge load error:', error);
                    console.error('Response:', xhr.responseText);
                    alert('An error occurred loading posts');
                }
            });
        });
        
        /**
         * Show Merge Modal
         */
        function showMergeModal(currentPostId, posts) {
            var modalHtml = `
                <div id="tbb-merge-modal" class="tbb-modal">
                    <div class="tbb-modal-overlay"></div>
                    <div class="tbb-modal-content">
                        <div class="tbb-modal-header">
                            <h3>Merge Discussion</h3>
                            <button class="tbb-modal-close" aria-label="Close">&times;</button>
                        </div>
                        <div class="tbb-modal-body">
                            <div class="merge-warning">
                                <strong>⚠️ Warning</strong>
                                <p>This will merge the current discussion into the selected one. All replies will be moved to the target discussion and this post will be deleted. This action cannot be undone.</p>
                            </div>
                            <div class="merge-post-selector">
                                <label for="merge-target-post"><strong>Merge into:</strong></label>
                                <select id="merge-target-post" required>
                                    <option value="">-- Select a discussion --</option>
                                    ${posts.map(p => `<option value="${p.id}">${p.title} (${p.replies} replies)</option>`).join('')}
                                </select>
                            </div>
                            <div class="form-actions">
                                <button type="button" class="forum-cancel-btn tbb-modal-close">Cancel</button>
                                <button type="button" class="forum-submit-btn" id="confirm-merge-btn" data-post-id="${currentPostId}">Merge Posts</button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            // Remove old merge modal if exists
            $('#tbb-merge-modal').remove();
            
            // Add new modal to body
            $('body').append(modalHtml);
            $('#tbb-merge-modal').fadeIn(300);
            $('body').css('overflow', 'hidden');
            
            // Handle merge confirmation
            $('#confirm-merge-btn').on('click', function() {
                var targetPostId = $('#merge-target-post').val();
                
                if (!targetPostId) {
                    alert('Please select a discussion to merge into');
                    return;
                }
                
                if (!confirm('Are you absolutely sure you want to merge these discussions?')) {
                    return;
                }
                
                $(this).prop('disabled', true).text('Merging...');
                
                $.ajax({
                    url: tbbForums.ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'tbb_admin_merge_posts',
                        nonce: tbbForums.nonce,
                        source_post_id: currentPostId,
                        target_post_id: targetPostId
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            window.location.href = response.data.redirect;
                        } else {
                            alert(response.data.message || 'An error occurred');
                            $('#confirm-merge-btn').prop('disabled', false).text('Merge Posts');
                        }
                    },
                    error: function() {
                        alert('An error occurred. Please try again.');
                        $('#confirm-merge-btn').prop('disabled', false).text('Merge Posts');
                    }
                });
            });
        }
        
    });
    
})(jQuery);

