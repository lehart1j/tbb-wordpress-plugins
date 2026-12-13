/**
 * TBB CTA Manager - Frontend JavaScript
 */

(function($) {
    'use strict';
    
    $(document).ready(function() {
        
        /**
         * Open Modal
         */
        $(document).on('click', '.tbb-cta-more-info', function(e) {
            e.preventDefault();
            
            var ctaId = $(this).data('cta-id');
            var modalContent = $('#tbb-cta-modal-' + ctaId).html();
            
            if (modalContent) {
                // Insert content into modal
                $('.tbb-cta-modal-body').html(modalContent);
                
                // Show overlay and modal
                $('#tbb-cta-modal-overlay')
                    .fadeIn(300)
                    .addClass('active');
                
                // Prevent body scroll
                $('body').css('overflow', 'hidden');
            }
        });
        
        /**
         * Close Modal - Close Button
         */
        $(document).on('click', '.tbb-cta-modal-close', function(e) {
            e.preventDefault();
            closeModal();
        });
        
        /**
         * Close Modal - Click Outside
         */
        $(document).on('click', '#tbb-cta-modal-overlay', function(e) {
            if ($(e.target).is('#tbb-cta-modal-overlay')) {
                closeModal();
            }
        });
        
        /**
         * Close Modal - ESC Key
         */
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape' || e.keyCode === 27) {
                if ($('#tbb-cta-modal-overlay').is(':visible')) {
                    closeModal();
                }
            }
        });
        
        /**
         * Close Modal Function
         */
        function closeModal() {
            $('#tbb-cta-modal-overlay')
                .removeClass('active')
                .fadeOut(300, function() {
                    $('.tbb-cta-modal-body').empty();
                });
            
            // Restore body scroll
            $('body').css('overflow', '');
        }
        
    });
    
})(jQuery);

