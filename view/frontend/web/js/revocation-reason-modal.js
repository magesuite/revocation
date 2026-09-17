// Singleton modal displayed when a disabled "Revoke order" button is clicked.
// Shows the reason why revocation is unavailable for the given order.
define(['Magento_Ui/js/modal/modal', 'mage/translate'], function (modal, $t) {
    'use strict';

    let modalInstance = null;
    let activeTrigger = null;

    function getModal() {
        if (modalInstance) {
            return modalInstance;
        }

        modalInstance = modal({
            type: 'popup',
            modalClass: 'cs-revocation__reason-modal',
            title: $t('Cannot revoke order'),
            responsive: false,
            innerScroll: false,
            closed: function () {
                if (activeTrigger) {
                    activeTrigger.setAttribute('aria-expanded', 'false');
                    activeTrigger = null;
                }
            },
            buttons: [
                {
                    text: $t('Close'),
                    class: 'action-secondary',
                    click: function () {
                        this.closeModal();
                    },
                },
            ],
        });

        return modalInstance;
    }

    return function () {
        document.querySelectorAll('[data-role="revocation-modal-trigger"]').forEach(function (trigger) {
            trigger.addEventListener('click', function () {
                const instance = getModal();

                activeTrigger = trigger;
                trigger.setAttribute('aria-expanded', 'true');
                instance.element[0].textContent = trigger.dataset.reason || '';
                instance.openModal();
            });
        });
    };
});
