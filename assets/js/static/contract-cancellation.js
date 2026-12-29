window.eu_owb = window.eu_owb || {};
window.eu_owb.contract_cancellation = window.eu_owb.contract_cancellation || {};

( function( $, eu_owb ) {
    eu_owb.contract_cancellation = {
        params: {},
        startTime: 0,

        init: function () {
            var self = eu_owb.contract_cancellation;

            self.params = eu_owb_woocommerce_contract_cancellation_params;
            self.startTime = self.getTimestampSec();

            $( document ).on( 'submit', 'form.contract-cancellation', self.onSubmit );
            $( document ).on( 'change', 'form.contract-cancellation input[name=cancellation_type], form.contract-cancellation input[name=cancellation_date_type], form.contract-cancellation select[name=contract_id]', self.onToggle );
            $( document ).on( 'click', '.contract-cancellation-print', self.onPrint );

            /**
             * Some (mobile) browsers print asynchronously - remove the print-only class after printing.
             */
            $( window ).on( 'afterprint', function() {
                $( 'body' ).removeClass( 'eu-owb-print-cancellation' );
            } );

            $( 'form.contract-cancellation' ).each( function() {
                self.toggleFields( $( this ) );
            } );
        },

        getTimestampSec: function() {
            return Math.floor( Date.now() / 1000 );
        },

        onToggle: function() {
            eu_owb.contract_cancellation.toggleFields( $( this ).closest( 'form' ) );
        },

        toggleFields: function( $form ) {
            var type = $form.find( 'input[name=cancellation_type]:checked' ).val(),
                dateType = $form.find( 'input[name=cancellation_date_type]:checked' ).val(),
                $contract = $form.find( 'select[name=contract_id]' );

            $form.find( '.form-row-cancellation-reason' ).toggleClass( 'hidden', 'extraordinary' !== type );
            $form.find( '.form-row-cancellation-date' ).toggleClass( 'hidden', 'date' !== dateType );

            if ( $contract.length > 0 ) {
                $form.find( '.form-row-contract-identification' ).toggleClass( 'hidden', '' !== $contract.val() );
            }
        },

        onPrint: function() {
            $( 'body' ).addClass( 'eu-owb-print-cancellation' );
            window.print();

            return false;
        },

        onSubmit: function() {
            var self = eu_owb.contract_cancellation,
                $form = $( this ),
                $noticeWrapper = $form.find( '.eu-owb-notice-wrapper' ),
                $mainButton = $form.find( '.button[type=submit]' ),
                data = $form.serialize(),
                endTime = self.getTimestampSec();

            $noticeWrapper.find( '.notice' ).remove();
            $form.find( '.woocommerce-invalid' ).removeClass( 'woocommerce-invalid woocommerce-invalid-required-field' );
            $form.addClass( 'loading' );
            $mainButton.prop( 'disabled', true ).addClass( 'loading' );

            $.ajax( {
                type: 'POST',
                url: self.params.wc_ajax_url.toString().replace( '%%endpoint%%', 'eu_owb_woocommerce_contract_cancellation' ),
                data: data + '&start_timestamp=' + self.startTime + '&end_timestamp=' + endTime,
                dataType: 'json',
            } ).done( function ( response ) {
                if ( ! response || ! response.success || ! response.data || 'undefined' === typeof response.data.html ) {
                    self.showErrors( $form, null );
                    return;
                }

                $form.removeClass( 'loading' );
                $form.find( '.eu-owb-form-fields' ).hide();
                $form.find( '.contract-cancellation-summary-wrapper' ).html( response.data.html );

                $form[0].scrollIntoView( {
                    behavior: 'smooth',
                    block: 'start'
                } );
            } ).fail( function ( xhr ) {
                var response = null;

                try {
                    response = JSON.parse( xhr.responseText );
                } catch( e ) {
                    response = null;
                }

                self.showErrors( $form, response );
            } );

            return false;
        },

        /**
         * Show the errors returned or a default error, e.g. in case the (cached) form expired.
         */
        showErrors: function( $form, response ) {
            var self = eu_owb.contract_cancellation,
                $noticeWrapper = $form.find( '.eu-owb-notice-wrapper' ),
                $mainButton = $form.find( '.button[type=submit]' ),
                errors = response && Array.isArray( response.data ) && response.data.length > 0 ? response.data : [ { 'message': self.params.i18n_default_error } ];

            $form.removeClass( 'loading' );
            $mainButton.prop( 'disabled', false ).removeClass( 'loading' );

            $.each( errors, function( i, error ) {
                $noticeWrapper.append( '<p class="woocommerce-error notice" role="alert">' + error.message + '</p>' );

                if ( error.hasOwnProperty( 'field' ) && error.field ) {
                    $form.find( '#contract-cancellation-' + error.field.replace( /_/g, '-' ) + '_field' ).addClass( 'woocommerce-invalid woocommerce-invalid-required-field' );
                }
            } );

            $noticeWrapper[0].scrollIntoView( {
                behavior: 'smooth',
                block: 'start'
            } );

            self.startTime = self.getTimestampSec();
        }
    };

    $( document ).ready( function() {
        eu_owb.contract_cancellation.init();
    } );
} )( jQuery, window.eu_owb );
