<?php

/**
 * Copyright 2024-2026 Wingify Software Pvt. Ltd.
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *    http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */

namespace vwo;

use PHPUnit\Framework\TestCase;
use vwo\SettingsAndTestCases;

/**
 * Force users (whitelistedSegments) on rollout and personalize rules.
 */
class ForceUsersRolloutPersonalizeTest extends TestCase
{
    private const SDK_KEY = 'abcd';
    // Must match fixture accountId so UUID hashes in whitelistedSegments align
    private const ACCOUNT_ID = 123456;

    private const FORCED_USER = 'qa_forced';
    private const FORCED_USER_2 = 'qa_forced_2';
    private const CONTROL_USER = 'other_user';

    private $testsData;

    /**
     * Loads shared settings fixtures before each test case.
     *
     * @return void
     */
    protected function setUp(): void
    {
        $this->testsData = SettingsAndTestCases::get();
    }

    /**
     * Verifies a forced rollout user is enabled even at 0% traffic.
     *
     * @return void
     */
    public function testRolloutForcedUserGetsOnAtZeroPercentTraffic()
    {
        $vwoClient = $this->initVwoWithSettings('ROLLOUT_FORCE_USERS_SETTINGS');
        $flag = $vwoClient->getFlag('feature1', ['id' => self::FORCED_USER]);

        $this->assertNotNull($flag);
        $this->assertTrue($flag->isEnabled(), 'Forced user must be enabled at 0% traffic');
        $this->assertEquals(42, $flag->getVariable('int', 0));
        $this->assertEquals('forced_rollout', $flag->getVariable('string', ''));
    }

    /**
     * Verifies a second user listed in a comma-separated Force On string is also forced.
     *
     * @return void
     */
    public function testRolloutCommaStringSecondUserIsAlsoForced()
    {
        $vwoClient = $this->initVwoWithSettings('ROLLOUT_FORCE_USERS_SETTINGS');
        $flag = $vwoClient->getFlag('feature1', ['id' => self::FORCED_USER_2]);

        $this->assertNotNull($flag);
        $this->assertTrue($flag->isEnabled());
        $this->assertEquals('forced_rollout', $flag->getVariable('string', ''));
    }

    /**
     * Verifies personalize variables win when both rollout and personalize force lists match.
     *
     * @return void
     */
    public function testRolloutAndPersonalizeBothForcedReturnsPersonalizeVariables()
    {
        $vwoClient = $this->initVwoWithSettings('ROLLOUT_AND_PERSONALIZE_FORCE_SETTINGS');
        $flag = $vwoClient->getFlag('feature1', ['id' => self::FORCED_USER]);

        $this->assertNotNull($flag);
        $this->assertTrue($flag->isEnabled(), 'Gate must pass via forced rollout');
        $this->assertEquals('personalize_forced', $flag->getVariable('string', ''));
    }

    /**
     * Verifies personalize Force On works without audience match when no rollout gate exists.
     *
     * @return void
     */
    public function testPersonalizeOnlyFeatureForcedWithoutAudienceMatch()
    {
        $vwoClient = $this->initVwoWithSettings('PERSONALIZE_FORCE_USERS_SETTINGS');
        $flag = $vwoClient->getFlag('feature1', ['id' => self::FORCED_USER]);

        $this->assertNotNull($flag);
        $this->assertTrue($flag->isEnabled());
        $this->assertEquals(77, $flag->getVariable('int', 0));
        $this->assertEquals('forced_personalize', $flag->getVariable('string', ''));
    }

    /**
     * Verifies personalize force does not bypass a failed rollout gate.
     *
     * @return void
     */
    public function testPersonalizeForceAloneUnderZeroPercentRolloutLeavesFlagDisabled()
    {
        $vwoClient = $this->initVwoWithSettings('ROLLOUT_0_PERSONALIZE_FORCE_ONLY_SETTINGS');
        $flag = $vwoClient->getFlag('feature1', ['id' => self::FORCED_USER]);

        $this->assertNotNull($flag);
        $this->assertFalse($flag->isEnabled(), 'Personalize force must not bypass failed rollout gate');
    }

    /**
     * Verifies the second rollout wins when the first misses and only the second is forced.
     *
     * @return void
     */
    public function testFirstRolloutMissesThenSecondForcedRolloutWins()
    {
        $vwoClient = $this->initVwoWithSettings('MULTI_ROLLOUT_FORCE_SECOND_SETTINGS');
        $flag = $vwoClient->getFlag('feature1', ['id' => self::FORCED_USER]);

        $this->assertNotNull($flag);
        $this->assertTrue($flag->isEnabled());
        $this->assertEquals('second_rollout_forced', $flag->getVariable('string', ''));
    }

    /**
     * Verifies force lists are ignored when isForcedVariationEnabled is false.
     *
     * @return void
     */
    public function testIsForcedVariationEnabledFalseIgnoresWhitelistedSegments()
    {
        $vwoClient = $this->initVwoWithSettings('ROLLOUT_FORCE_DISABLED_SETTINGS');
        $flag = $vwoClient->getFlag('feature1', ['id' => self::FORCED_USER]);

        $this->assertNotNull($flag);
        $this->assertFalse($flag->isEnabled(), 'Force lists must be ignored when force toggle is off');
    }

    /**
     * Verifies a non-forced user does not get rollout at 0% traffic.
     *
     * @return void
     */
    public function testControlUserNotForcedOnRolloutAtZeroPercent()
    {
        $vwoClient = $this->initVwoWithSettings('ROLLOUT_FORCE_USERS_SETTINGS');
        $flag = $vwoClient->getFlag('feature1', ['id' => self::CONTROL_USER]);

        $this->assertNotNull($flag);
        $this->assertFalse($flag->isEnabled());
    }

    /**
     * Verifies a non-forced user does not get personalize without audience match.
     *
     * @return void
     */
    public function testControlUserNotForcedOnPersonalizeWithoutAudience()
    {
        $vwoClient = $this->initVwoWithSettings('PERSONALIZE_FORCE_USERS_SETTINGS');
        $flag = $vwoClient->getFlag('feature1', ['id' => self::CONTROL_USER]);

        $this->assertNotNull($flag);
        $this->assertFalse($flag->isEnabled());
    }

    /**
     * Verifies a non-forced user stays off when rollout and personalize force lists exist.
     *
     * @return void
     */
    public function testControlUserNotForcedWhenRolloutAndPersonalizeListsExist()
    {
        $vwoClient = $this->initVwoWithSettings('ROLLOUT_AND_PERSONALIZE_FORCE_SETTINGS');
        $flag = $vwoClient->getFlag('feature1', ['id' => self::CONTROL_USER]);

        $this->assertNotNull($flag);
        $this->assertFalse($flag->isEnabled());
    }

    /**
     * Verifies rollout Force Off hard-excludes a user even at 100% traffic.
     *
     * @return void
     */
    public function testRolloutForceOffUserExcludedEvenAtHundredPercentTraffic()
    {
        $vwoClient = $this->initVwoWithSettings('ROLLOUT_FORCE_OFF_HARD_EXCLUDE_SETTINGS');
        $flag = $vwoClient->getFlag('feature1', ['id' => self::FORCED_USER]);

        $this->assertNotNull($flag);
        $this->assertFalse($flag->isEnabled(), 'Rollout Force Off user must be hard-excluded');
    }

    /**
     * Verifies a Force On user still gets rollout when another user is Force Off.
     *
     * @return void
     */
    public function testRolloutForceOnUserStillGetsRolloutWhenSiblingIsForceOff()
    {
        $vwoClient = $this->initVwoWithSettings('ROLLOUT_FORCE_OFF_HARD_EXCLUDE_SETTINGS');
        $flag = $vwoClient->getFlag('feature1', ['id' => self::FORCED_USER_2]);

        $this->assertNotNull($flag);
        $this->assertTrue($flag->isEnabled());
        $this->assertEquals('forced_rollout', $flag->getVariable('string', ''));
    }

    /**
     * Builds a VWO client initialized with a named settings fixture from the e2e settings package.
     *
     * @param string $settingsKey Settings key from SettingsAndTestCases
     * @return VWO VWO client instance
     */
    private function initVwoWithSettings($settingsKey)
    {
        $this->assertArrayHasKey($settingsKey, $this->testsData, 'Missing settings fixture: ' . $settingsKey);
        $settings = $this->testsData[$settingsKey];

        $vwoBuilder = new VWOBuilder([
            'accountId' => (string) self::ACCOUNT_ID,
            'sdkKey' => self::SDK_KEY,
        ]);
        $vwoBuilder->setLogger();
        $vwoBuilder->setSettings($settings);

        return VWO::init([
            'sdkKey' => self::SDK_KEY,
            'accountId' => (string) self::ACCOUNT_ID,
            'vwoBuilder' => $vwoBuilder,
        ]);
    }
}
