<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Model;

class ValidatorChain implements Validator\ValidatorInterface
{
    public function __construct(
        protected \Magento\Framework\Validation\ValidationResultFactory $validationResultFactory,
        protected array $validators = []
    ) {
        $this->validationResultFactory = $validationResultFactory;

        foreach ($validators as $validator) {
            if (!$validator instanceof Validator\ValidatorInterface) {
                throw new \Magento\Framework\Exception\LocalizedException(
                    __('Validator must implement ValidatorInterface.')
                );
            }
        }

        $this->validators = $validators;
    }

    public function validate(\Magento\Sales\Api\Data\OrderInterface $order): \Magento\Framework\Validation\ValidationResult
    {
        foreach ($this->validators as $validator) {
            $validationResult = $validator->validate($order);

            if (!$validationResult->isValid()) {
                return $validationResult;
            }
        }

        return $this->validationResultFactory->create(['errors' => []]);
    }
}
