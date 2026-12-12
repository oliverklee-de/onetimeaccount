<?php

declare(strict_types=1);

namespace OliverKlee\Onetimeaccount\Tests\Functional\Controller;

use OliverKlee\Onetimeaccount\Controller\UserWithoutAutologinController;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Http\Stream;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequestContext;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

#[CoversClass(UserWithoutAutologinController::class)]
final class UserWithoutAutologinControllerTest extends FunctionalTestCase
{
    private const ASSERTIONS_PATH = __DIR__ . '/Assertions/UserWithoutAutologinController';
    private const FIXTURES_PATH = __DIR__ . '/Fixtures/UserWithoutAutologinController';

    private const PAGE_UID = 1;

    protected array $testExtensionsToLoad = [
        'oliverklee/feuserextrafields',
        'oliverklee/oelib',
        'oliverklee/onetimeaccount',
    ];

    protected array $coreExtensionsToLoad = [
        'typo3/cms-fluid-styled-content',
    ];

    protected array $pathsToLinkInTestInstance = [
        'typo3conf/ext/onetimeaccount/Tests/Functional/Controller/Fixtures/Sites/' => 'typo3conf/sites',
    ];

    protected array $configurationToUseInTestInstance = [
        'FE' => [
            'cacheHash' => [
                'enforceValidation' => false,
            ],
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->importCSVDataSet(__DIR__ . '/Fixtures/Sites/SiteStructure.csv');
        $this->importCSVDataSet(self::FIXTURES_PATH . '/FrontendUserGroups.csv');
        $this->importCSVDataSet(self::FIXTURES_PATH . '/OnetimeAccountContentElement.csv');

        $this->setUpFrontendRootPage(1, [
            'constants' => [
                'EXT:fluid_styled_content/Configuration/TypoScript/constants.typoscript',
                'EXT:onetimeaccount/Configuration/TypoScript/constants.typoscript',
            ],
            'setup' => [
                'EXT:fluid_styled_content/Configuration/TypoScript/setup.typoscript',
                'EXT:onetimeaccount/Configuration/TypoScript/setup.typoscript',
                'EXT:onetimeaccount/Tests/Functional/Controller/Fixtures/TypoScript/Setup/Rendering.typoscript',
            ],
        ]);
    }

    /**
     * @return array<string, array{0: non-empty-string}>
     */
    public static function nonDateInputFieldKeysDataProvider(): array
    {
        return [
            'company' => ['company'],
            'department' => ['department'],
            'gender' => ['gender'],
            'name' => ['name'],
            'firstName' => ['firstName'],
            'lastName' => ['lastName'],
            'title' => ['title'],
            'address' => ['address'],
            'zip' => ['zip'],
            'city' => ['city'],
            'zone' => ['zone'],
            'country' => ['country'],
            'email' => ['email'],
            'telephone' => ['telephone'],
            'www' => ['www'],
            'membershipNumber' => ['membershipNumber'],
            'status' => ['status'],
            'vatIn' => ['vatIn'],
            'comments' => ['comments'],
        ];
    }

    /**
     * @return array<string, array{0: non-empty-string}>
     */
    public static function checkboxFieldKeysDataProvider(): array
    {
        return [
            'privacy' => ['privacy'],
            'termsAcknowledged' => ['termsAcknowledged'],
        ];
    }

    /**
     * @param non-empty-string $key
     */
    #[Test]
    #[DataProvider('nonDateInputFieldKeysDataProvider')]
    #[DataProvider('checkboxFieldKeysDataProvider')]
    public function newActionHasAllNonDateFields(string $key): void
    {
        $request = (new InternalRequest())->withPageId(self::PAGE_UID);
        $context = (new InternalRequestContext())->withFrontendUserId(1);

        $html = (string)$this->executeFrontendSubRequest($request, $context)->getBody();

        self::assertStringContainsString('name="tx_onetimeaccount_withoutautologin[user][' . $key . ']"', $html);
    }

    /**
     * @return array<string, array{0: non-empty-string}>
     */
    public static function dateFieldInputKeysDataProvider(): array
    {
        return [
            'dateOfBirth' => ['dateOfBirth'],
        ];
    }

    /**
     * @param non-empty-string $key
     */
    #[Test]
    #[DataProvider('dateFieldInputKeysDataProvider')]
    public function newActionHasAllDateFields(string $key): void
    {
        $request = (new InternalRequest())->withPageId(self::PAGE_UID);
        $context = (new InternalRequestContext())->withFrontendUserId(1);

        $html = (string)$this->executeFrontendSubRequest($request, $context)->getBody();

        self::assertStringContainsString('name="tx_onetimeaccount_withoutautologin[user][' . $key . '][date]"', $html);
        self::assertStringContainsString(
            'name="tx_onetimeaccount_withoutautologin[user][' . $key . '][dateFormat]"',
            $html,
        );
    }

    /**
     * Note: This test does not test the checkbox labels as those are interpolated with the link to the corresponding
     * page before outputting, and hence cannot be tested using a simple `assertStringContainsString` with the raw
     * label.
     *
     *
     * @param non-empty-string $key
     */
    #[Test]
    #[DataProvider('nonDateInputFieldKeysDataProvider')]
    #[DataProvider('dateFieldInputKeysDataProvider')]
    public function newActionHasLabelsForAllInputFields(string $key): void
    {
        $request = (new InternalRequest())->withPageId(self::PAGE_UID);
        $context = (new InternalRequestContext())->withFrontendUserId(1);

        $html = (string)$this->executeFrontendSubRequest($request, $context)->getBody();

        $expected = LocalizationUtility::translate($key, 'onetimeaccount');
        self::assertIsString($expected);
        self::assertStringContainsString($expected, $html);
    }

    #[Test]
    public function newActionHasCaptcha(): void
    {
        $request = (new InternalRequest())->withPageId(self::PAGE_UID);
        $context = (new InternalRequestContext())->withFrontendUserId(1);

        $html = (string)$this->executeFrontendSubRequest($request, $context)->getBody();

        self::assertStringContainsString('name="tx_onetimeaccount_withoutautologin[captcha][givenAnswer]"', $html);
    }

    #[Test]
    public function newActionWithRedirectUrlInQueryRendersHiddenRedirectUrl(): void
    {
        $redirectUrl = '/?id=1';
        $request = (new InternalRequest())
            ->withPageId(self::PAGE_UID)
            ->withQueryParameter('redirect_url', $redirectUrl);

        $html = (string)$this->executeFrontendSubRequest($request)->getBody();

        self::assertStringContainsString('name="redirect_url" value="' . $redirectUrl . '"', $html);
    }

    #[Test]
    public function newActionRendersConfiguredUserGroups(): void
    {
        $request = (new InternalRequest())->withPageId(self::PAGE_UID);

        $html = (string)$this->executeFrontendSubRequest($request)->getBody();

        self::assertStringContainsString('Members', $html);
        self::assertStringContainsString('Guests', $html);
    }

    #[Test]
    public function createActionWithoutCaptchaPersistsAndEnrichesUser(): void
    {
        $email = 'mini.slowness@example.com';
        $request = (new InternalRequest())->withPageId(3);
        $formHtml = (string)$this->executeFrontendSubRequest($request)->getBody();
        $request = $this->createActionRequest([
            'user' => [
                'email' => $email,
                'firstName' => 'Mini',
                'lastName' => 'Slowness',
                'termsAcknowledged' => '1',
                'privacy' => '1',
            ],
            'userGroup' => '1',
        ], $this->getTrustedPropertiesToken($formHtml), 3);

        $response = $this->executeFrontendSubRequest($request);

        self::assertSame(200, $response->getStatusCode());
        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/CreatedFrontendUser.csv');
    }

    #[Test]
    public function createActionWithUnconfiguredUserGroupAssignsConfiguredGroups(): void
    {
        $email = 'unconfigured.group@example.com';
        $request = (new InternalRequest())->withPageId(3);
        $formHtml = (string)$this->executeFrontendSubRequest($request)->getBody();
        $request = $this->createActionRequest([
            'user' => ['email' => $email, 'name' => 'Unconfigured Group'],
            'userGroup' => '3',
        ], $this->getTrustedPropertiesToken($formHtml), 3);

        $response = $this->executeFrontendSubRequest($request);

        self::assertSame(200, $response->getStatusCode());
        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/CreatedFrontendUserWithConfiguredGroups.csv');
    }

    #[Test]
    public function createActionWithInvalidCaptchaDoesNotPersistUser(): void
    {
        $email = 'invalid.captcha@example.com';
        $request = (new InternalRequest())->withPageId(self::PAGE_UID);
        $formHtml = (string)$this->executeFrontendSubRequest($request)->getBody();
        $captcha = $this->getCaptchaArguments($formHtml);
        $captcha['givenAnswer'] = 'incorrect';
        $request = $this->createActionRequest([
            'user' => ['email' => $email, 'name' => 'Invalid Captcha'],
            'captcha' => $captcha,
        ], $this->getTrustedPropertiesToken($formHtml));

        $response = $this->executeFrontendSubRequest($request);
        $html = (string)$response->getBody();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('Validation failed while trying to call', $html);
        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/NoFrontendUsers.csv');
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function createActionRequest(
        array $arguments,
        string $trustedPropertiesToken,
        int $pageUid = self::PAGE_UID,
    ): InternalRequest {
        $body = new Stream('php://temp', 'rw');
        $body->write(\http_build_query([
            'tx_onetimeaccount_withoutautologin' => [
                'action' => 'create',
                '__trustedProperties' => $trustedPropertiesToken,
            ] + $arguments,
        ]));

        return (new InternalRequest())
            ->withPageId($pageUid)
            ->withMethod('POST')
            ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
            ->withBody($body);
    }

    /**
     * @return array{givenAnswer: non-empty-string, validUntil: array{date: non-empty-string, dateFormat:
     *     non-empty-string}}
     */
    private function getCaptchaArguments(string $html): array
    {
        self::assertSame(
            1,
            preg_match('~<select id="onetimeaccount-captcha"[^>]*>(.*?)</select>~s', $html, $selectMatches),
        );
        self::assertGreaterThanOrEqual(
            2,
            preg_match_all('~<option value="([^"]+)"~', $selectMatches[1], $answerMatches),
        );
        self::assertArrayHasKey(1, $answerMatches[1]);
        self::assertSame(
            1,
            preg_match(
                '~name="tx_onetimeaccount_withoutautologin\[captcha\]\[validUntil\]\[date\]"[^>]*value="([^"]+)"~',
                $html,
                $dateMatches,
            ),
        );
        self::assertSame(
            1,
            preg_match(
                '~name="tx_onetimeaccount_withoutautologin\[captcha\]'
                . '\[validUntil\]\[dateFormat\]"[^>]*value="([^"]+)"~',
                $html,
                $dateFormatMatches,
            ),
        );

        return [
            'givenAnswer' => $answerMatches[1][1],
            'validUntil' => [
                'date' => $dateMatches[1],
                'dateFormat' => $dateFormatMatches[1],
            ],
        ];
    }

    private function getTrustedPropertiesToken(string $html): string
    {
        self::assertSame(
            1,
            preg_match(
                '~name="tx_onetimeaccount_withoutautologin\[__trustedProperties\]"[^>]*value="([^"]+)"~',
                $html,
                $matches,
            ),
        );

        return \html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5);
    }
}
