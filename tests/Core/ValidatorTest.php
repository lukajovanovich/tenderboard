<?php

declare(strict_types=1);

namespace Tests\Core;

use App\Core\Validator;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    /** Fixed "today" so date tests never depend on when they are run. */
    private const TODAY = '2026-12-01';

    private static function validate(array $data, array $rules): Validator
    {
        return new Validator($data, $rules, new DateTimeImmutable(self::TODAY));
    }

    /** @return array<string, array{string, mixed, bool}> rule, value, should pass */
    public static function ruleCases(): array
    {
        return [
            'required ok'                 => ['required', 'x', true],
            'required empty'              => ['required', '', false],
            'required only spaces'        => ['required', '   ', false],
            'required missing array'      => ['required', ['a'], false],
            'email ok'                    => ['email', 'firma@primer.rs', true],
            'email without at'            => ['email', 'firma.primer.rs', false],
            'email without domain'        => ['email', 'firma@', false],
            'min exactly'                 => ['min:3', 'abc', true],
            'min too short'               => ['min:3', 'ab', false],
            'min counts characters'       => ['min:3', 'čđž', true],
            'max exactly'                 => ['max:5', 'abcde', true],
            'max too long'                => ['max:5', 'abcdef', false],
            'max counts characters'       => ['max:3', 'šćž', true],
            'numeric integer'             => ['numeric', '1500', true],
            'numeric decimal'             => ['numeric', '1500.50', true],
            'numeric text'                => ['numeric', '15oo', false],
            'min_value equal'             => ['min_value:0', '0', true],
            'min_value below'             => ['min_value:0', '-1', false],
            'min_value text'              => ['min_value:0', 'abc', false],
            'max_value equal'             => ['max_value:100', '100', true],
            'max_value above'             => ['max_value:100', '100.01', false],
            'max_value text'              => ['max_value:100', 'abc', false],
            'date ok'                     => ['date', '2026-12-31', true],
            'date leap day'               => ['date', '2028-02-29', true],
            'date impossible'             => ['date', '2026-02-30', false],
            'date wrong format'           => ['date', '31.12.2026', false],
            'after_today tomorrow'        => ['after_today', '2026-12-02', true],
            'after_today today'           => ['after_today', self::TODAY, false],
            'after_today yesterday'       => ['after_today', '2026-11-30', false],
            'url https'                   => ['url', 'https://firma.rs', true],
            'url http with path'          => ['url', 'http://firma.rs/o-nama', true],
            'url without scheme'          => ['url', 'firma.rs', false],
            'url javascript scheme'       => ['url', 'javascript:alert(1)', false],
            'url ftp scheme'              => ['url', 'ftp://firma.rs', false],
            'in allowed'                  => ['in:open,closed', 'open', true],
            'in not allowed'              => ['in:open,closed', 'deleted', false],
        ];
    }

    #[DataProvider('ruleCases')]
    public function testRule(string $rule, mixed $value, bool $shouldPass): void
    {
        $validator = self::validate(['field' => $value], ['field' => 'required|' . $rule]);

        self::assertSame(!$shouldPass, $validator->fails(), json_encode($validator->errors(), JSON_UNESCAPED_UNICODE));
    }

    public function testOptionalEmptyFieldSkipsOtherRules(): void
    {
        $validator = self::validate(['website' => ''], ['website' => 'url|max:255']);

        self::assertFalse($validator->fails());
    }

    public function testOptionalFilledFieldIsStillValidated(): void
    {
        $validator = self::validate(['website' => 'nije-sajt'], ['website' => 'url']);

        self::assertTrue($validator->fails());
    }

    public function testConfirmedPasses(): void
    {
        $validator = self::validate(
            ['password' => 'tajna1234', 'password_confirmation' => 'tajna1234'],
            ['password' => 'required|confirmed'],
        );

        self::assertFalse($validator->fails());
    }

    public function testConfirmedFailsWhenDifferentOrMissing(): void
    {
        $different = self::validate(['password' => 'tajna1234', 'password_confirmation' => 'drugo'], ['password' => 'confirmed']);
        $missing = self::validate(['password' => 'tajna1234'], ['password' => 'confirmed']);

        self::assertSame('Lozinke se ne poklapaju.', $different->errors()['password']);
        self::assertTrue($missing->fails());
    }

    public function testErrorMessagesAreInSerbianWithParameter(): void
    {
        $validator = self::validate(['name' => 'a', 'email' => ''], [
            'name'  => 'required|min:2',
            'email' => 'required|email',
        ]);

        self::assertSame([
            'name'  => 'Mora imati najmanje 2 karaktera.',
            'email' => 'Ovo polje je obavezno.',
        ], $validator->errors());
    }

    public function testOnlyFirstErrorPerFieldIsReported(): void
    {
        $validator = self::validate(['email' => str_repeat('a', 300)], ['email' => 'required|email|max:190']);

        self::assertSame(['email' => 'Unesite ispravnu email adresu.'], $validator->errors());
    }

    public function testValidatedReturnsTrimmedValuesOfRuledFieldsOnly(): void
    {
        $validator = self::validate(
            ['name' => '  Firma doo  ', 'is_admin' => '1'],
            ['name' => 'required'],
        );

        self::assertSame(['name' => 'Firma doo'], $validator->validated());
    }

    public function testNoTrimKeepsSpaces(): void
    {
        $validator = self::validate(['password' => ' tajna '], ['password' => 'no_trim|required']);

        self::assertSame(' tajna ', $validator->validated()['password']);
    }

    public function testMissingFieldIsReturnedAsEmptyString(): void
    {
        $validator = self::validate([], ['industry' => 'max:100']);

        self::assertSame(['industry' => ''], $validator->validated());
    }

    public function testUnknownRuleThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        self::validate(['x' => 'y'], ['x' => 'nepostojece_pravilo']);
    }
}
