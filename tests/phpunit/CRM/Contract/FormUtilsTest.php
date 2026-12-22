<?php

declare(strict_types = 1);

use Civi\Api4\ContributionRecur;
use Civi\Api4\CustomField;

/**
 * @group headless
 *
 * @covers \CRM_Contract_FormUtils
 */
class CRM_Contract_FormUtilsTest extends CRM_Contract_ContractTestBase {

  protected function setUp(): void {
    parent::setUp();
    CRM_Core_Session::singleton()->getStatus(TRUE);
  }

  public function testPaymentAmountWithoutRecurringContribution(): void {
    self::assertSame(
      CRM_Utils_Money::format(120.00, CRM_Core_Config::singleton()->defaultCurrency),
      $this->renderAnnualAmount(NULL)
    );
    self::assertEmpty(CRM_Core_Session::singleton()->getStatus(TRUE));
  }

  public function testPaymentAmountUsesCurrencyOfRecurringContribution(): void {
    self::assertNotSame('GBP', CRM_Core_Config::singleton()->defaultCurrency);
    $recurringContribution = ContributionRecur::create(FALSE)
      ->setValues([
        'contact_id' => $this->createContactWithRandomEmail()['id'],
        'amount' => 10.00,
        'currency' => 'GBP',
        'frequency_interval' => 1,
        'frequency_unit' => 'month',
      ])
      ->execute()
      ->single();

    self::assertSame(
      CRM_Utils_Money::format(120.00, 'GBP'),
      $this->renderAnnualAmount($recurringContribution['id'])
    );
    self::assertEmpty(CRM_Core_Session::singleton()->getStatus(TRUE));
  }

  public function testMissingRecurringContributionIsReported(): void {
    $this->renderAnnualAmount(999999);

    $status = CRM_Core_Session::singleton()->getStatus(TRUE);
    self::assertCount(1, $status);
    self::assertStringContainsString('[999999]', $status[0]['text']);
  }

  /**
   * Returns the annual amount as shown on the membership view.
   */
  private function renderAnnualAmount(?int $recurringContributionId): string {
    $recurringField = $this->getPaymentField('membership_recurring_contribution');
    $annualField = $this->getPaymentField('membership_annual');
    $groupId = $annualField['custom_group_id'];

    $form = new CRM_Core_Form();
    $form->assign('viewCustomData', [
      $groupId => [
        1 => [
          'fields' => [
            $recurringField['id'] => ['data' => $recurringContributionId],
            $annualField['id'] => ['data' => '120.00', 'field_value' => ''],
          ],
        ],
      ],
    ]);
    (new CRM_Contract_FormUtils($form, 'Membership'))->setPaymentAmountCurrency();

    return $form->getTemplateVars('viewCustomData')[$groupId][1]['fields'][$annualField['id']]['field_value'];
  }

  /**
   * @phpstan-return array{id: int, custom_group_id: int}
   */
  private function getPaymentField(string $name): array {
    /** @phpstan-var array{id: int, custom_group_id: int} $field */
    $field = CustomField::get(FALSE)
      ->addSelect('id', 'custom_group_id')
      ->addWhere('custom_group_id.name', '=', 'membership_payment')
      ->addWhere('name', '=', $name)
      ->execute()
      ->single();

    return $field;
  }

}
