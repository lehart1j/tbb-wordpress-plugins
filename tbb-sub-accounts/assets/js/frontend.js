/**
 * TBB School Accounts - Frontend JavaScript
 */

(function($) {
    'use strict';
    
    // Copy URL to clipboard
    $(document).on('click', '.tbb-copy-btn', function() {
        var target = $(this).data('target');
        var input = $('#' + target);
        
        input.select();
        document.execCommand('copy');
        
        var $btn = $(this);
        var originalText = $btn.text();
        $btn.text('Copied!');
        
        setTimeout(function() {
            $btn.text(originalText);
        }, 2000);
    });
    
    // Generate new token
    $(document).on('click', '.tbb-generate-btn, .tbb-regenerate-btn', function() {
        var $btn = $(this);
        var schoolId = $btn.data('school-id');
        var userType = $btn.data('type');
        
        if ($btn.hasClass('tbb-regenerate-btn')) {
            if (!confirm('Are you sure? This will invalidate the current link.')) {
                return;
            }
        }
        
        $btn.prop('disabled', true).text('Generating...');
        
        $.ajax({
            url: tbbSchoolAccounts.ajaxurl,
            type: 'POST',
            data: {
                action: 'tbb_generate_school_token',
                nonce: tbbSchoolAccounts.nonce,
                school_id: schoolId,
                user_type: userType
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('Error: ' + response.data);
                    $btn.prop('disabled', false).text('Try Again');
                }
            },
            error: function() {
                alert('Error generating token');
                $btn.prop('disabled', false).text('Try Again');
            }
        });
    });
    
    // Delete sub-user
    $(document).on('click', '.tbb-delete-user-btn', function() {
        var $btn = $(this);
        var userId = $btn.data('user-id');
        var userName = $btn.data('user-name');
        
        if (!confirm('Are you sure you want to delete ' + userName + '? This cannot be undone.')) {
            return;
        }
        
        $btn.prop('disabled', true).text('Deleting...');
        
        $.ajax({
            url: tbbSchoolAccounts.ajaxurl,
            type: 'POST',
            data: {
                action: 'tbb_delete_subuser',
                nonce: tbbSchoolAccounts.nonce,
                subuser_id: userId
            },
            success: function(response) {
                if (response.success) {
                    $btn.closest('tr').fadeOut(function() {
                        $(this).remove();
                    });
                } else {
                    alert('Error: ' + response.data);
                    $btn.prop('disabled', false).text('Delete');
                }
            },
            error: function() {
                alert('Error deleting user');
                $btn.prop('disabled', false).text('Delete');
            }
        });
    });
    
    // Toggle confirmation emails preference
    $(document).on('change', '.tbb-confirmation-emails-checkbox', function() {
        var $checkbox = $(this);
        var schoolId = $checkbox.data('school-id');
        var enabled = $checkbox.is(':checked');
        
        // Get AJAX URL and nonce - try data attributes first (for dynamically inserted checkboxes), then fallback to localized script
        var ajaxUrl = $checkbox.data('ajax-url') || (typeof tbbSchoolAccounts !== 'undefined' ? tbbSchoolAccounts.ajaxurl : '');
        var nonce = $checkbox.data('nonce') || (typeof tbbSchoolAccounts !== 'undefined' ? tbbSchoolAccounts.nonce : '');
        
        if (!ajaxUrl || !nonce) {
            console.error('TBB School Accounts: AJAX URL or nonce not available');
            alert('Error: Unable to save preference. Please refresh the page and try again.');
            $checkbox.prop('checked', !enabled); // Revert checkbox
            return;
        }
        
        // Disable checkbox while saving
        $checkbox.prop('disabled', true);
        
        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'tbb_toggle_confirmation_emails',
                nonce: nonce,
                enabled: enabled ? '1' : '0'
            },
            success: function(response) {
                if (response.success) {
                    // Show brief success message
                    var $label = $checkbox.closest('label');
                    var $feedback = $('<span style="margin-left: 10px; color: #00a32a; font-size: 13px;">✓ Saved</span>');
                    $label.find('.tbb-feedback').remove();
                    $label.append($feedback);
                    
                    setTimeout(function() {
                        $feedback.fadeOut(function() {
                            $(this).remove();
                        });
                    }, 2000);
                } else {
                    // Revert checkbox on error
                    $checkbox.prop('checked', !enabled);
                    alert('Error: ' + (response.data || 'Failed to save preference'));
                }
            },
            error: function() {
                // Revert checkbox on error
                $checkbox.prop('checked', !enabled);
                alert('Error saving preference. Please try again.');
            },
            complete: function() {
                // Re-enable checkbox
                $checkbox.prop('disabled', false);
            }
        });
    });
    
})(jQuery);

