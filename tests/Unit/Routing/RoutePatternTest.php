<?php


declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Routing;

use Everfrost\Silverweave\Routing\RoutePattern;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RoutePatternTest extends TestCase
{
    public function testItMatchesStaticPaths(): void
    {
        $pattern = new RoutePattern('/projects');


        self::assertFalse($pattern->isDynamic());
        self::assertSame('/projects', $pattern->path());
        self::assertSame([], $pattern->parameterNames());


        self::assertSame([], $pattern->match('/projects'));
        self::assertNull($pattern->match('/clients'));
    }


    public function testItMatchesDynamicPaths(): void
    {
        $pattern = new RoutePattern('/projects/{id}');


        self::assertTrue($pattern->isDynamic());


        self::assertSame(
            ['id'],
            $pattern->parameterNames()
        );


        self::assertSame(
            ['id' => '42'],
            $pattern->match('/projects/42')
        );
    }


    public function testItExtractsMultipleParameters(): void
    {
        $pattern = new RoutePattern(
            '/clients/{clientId}/projects/{projectId}'
        );


        self::assertSame(
            ['clientId', 'projectId'],
            $pattern->parameterNames()
        );


        self::assertSame(
            [
                'clientId' => '15',
                'projectId' => '42',
            ],
            $pattern->match('/clients/15/projects/42')
        );
    }


    public function testItRejectsNonMatchingPaths(): void
    {
        $pattern = new RoutePattern('/projects/{id}');


        self::assertNull($pattern->match('/projects'));
        self::assertNull($pattern->match('/projects/'));
        self::assertNull($pattern->match('/projects/42/'));
        self::assertNull($pattern->match('/clients/42'));
        self::assertNull($pattern->match('/projects/42/edit'));
    }


    public function testItEscapesStaticSegments(): void
    {
        $pattern = new RoutePattern('/api.v1/{id}');


        self::assertSame(
            ['id' => '42'],
            $pattern->match('/api.v1/42')
        );


        self::assertNull($pattern->match('/apiXv1/42'));
    }


    public function testItPreservesEncodedParameters(): void
    {
        $pattern = new RoutePattern('/rooms/{room}');


        self::assertSame(
            ['room' => 'main%20hall'],
            $pattern->match('/rooms/main%20hall')
        );
    }


    public function testItRejectsDuplicateParameters(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );


        $this->expectExceptionMessageIs(
            'Duplicate route parameter: id'
        );


        new RoutePattern('/projects/{id}/members/{id}');
    }


    #[DataProvider('invalidPatternProvider')]
    public function testItRejectsInvalidPatterns(
        string $path
    ): void {
        $this->expectException(
            InvalidArgumentException::class
        );


        $this->expectExceptionMessageIs(
            'Invalid route parameter syntax.'
        );


        new RoutePattern($path);
    }


    /**
     * @return array<string, array{string}>
     */
    public static function invalidPatternProvider(): array
    {
        return [
            'empty-name' => ['/projects/{}'],
            'unclosed' => ['/projects/{id'],
            'unopened' => ['/projects/id}'],
            'numeric-name' => ['/projects/{42}'],
            'invalid-character' => ['/projects/{project-id}'],
            'partial-segment' => ['/projects/id-{id}'],
        ];
    }

    public function testItAppliesParameterConstraints(): void
    {
        $pattern = new RoutePattern('/projects/{id}', ['id' => '[0-9]+']);

        self::assertSame(['id' => '[0-9]+'], $pattern->constraints());
        self::assertSame(['id' => '42'], $pattern->match('/projects/42'));
        self::assertNull($pattern->match('/projects/abc'));
        self::assertNull($pattern->match('/projects/42abc'));
    }

    public function testItAppliesMultipleConstraints(): void
    {
        $pattern = new RoutePattern(
            '/archive/{year}/{month}',
            [
                'year' => '[0-9]{4}',
                'month' => '0[1-9]|1[0-2]',
            ]
        );

        self::assertSame(
            [
                'year' => '2026',
                'month' => '12',
            ],
            $pattern->match('/archive/2026/12')
        );
        self::assertNull($pattern->match('/archive/2026/13'));
        self::assertNull($pattern->match('/archive/26/12'));
    }

    public function testItSupportsCapturingGroupsInConstraints(): void
    {
        $pattern = new RoutePattern(
            '/{language}/{id}',
            [
                'language' => '(fr|en)',
                'id' => '[0-9]+',
            ]
        );

        self::assertSame(
            [
                'language' => 'fr',
                'id' => '42',
            ],
            $pattern->match('/fr/42')
        );
        self::assertNull($pattern->match('/de/42'));
    }

    public function testItSupportsOptionalParameters(): void
    {
        $pattern = new RoutePattern('/projects/{id?}');

        self::assertTrue($pattern->isOptional('id'));
        self::assertFalse($pattern->isOptional('name'));
        self::assertSame(['id'], $pattern->optionalParameterNames());
        self::assertSame([], $pattern->match('/projects'));
        self::assertSame(['id' => '42'], $pattern->match('/projects/42'));
        self::assertNull($pattern->match('/projects/'));
    }

    public function testItSupportsMultipleOptionalParameters(): void
    {
        $pattern = new RoutePattern('/archive/{year?}/{month?}');

        self::assertSame([], $pattern->match('/archive'));
        self::assertSame(['year' => '2026'], $pattern->match('/archive/2026'));
        self::assertSame(
            [
                'year' => '2026',
                'month' => '12',
            ],
            $pattern->match('/archive/2026/12')
        );
        self::assertNull($pattern->match('/archive/2026/12/15'));
    }

    public function testItSupportsOptionalRootParameters(): void
    {
        $pattern = new RoutePattern('/{language?}');

        self::assertSame([], $pattern->match('/'));
        self::assertSame(['language' => 'fr'], $pattern->match('/fr'));
    }

    public function testItConstrainsOptionalParameters(): void
    {
        $pattern = new RoutePattern('/projects/{id?}', ['id' => '[0-9]+']);

        self::assertSame([], $pattern->match('/projects'));
        self::assertSame(['id' => '42'], $pattern->match('/projects/42'));
        self::assertNull($pattern->match('/projects/abc'));
    }

    public function testItRejectsUnknownConstraints(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Unknown route parameter: name');

        new RoutePattern('/projects/{id}', ['name' => '[a-z]+']);
    }

    public function testItRejectsInvalidConstraints(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Invalid route constraint: id');

        new RoutePattern('/projects/{id}', ['id' => '[0-9']);
    }

    #[DataProvider('invalidOptionalPatternProvider')]
    public function testItRejectsInvalidOptionalPositions(string $path): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Required segments cannot follow optional parameters.');

        new RoutePattern($path);
    }

    /**
     * @return array<string, array{string}>
    */
    public static function invalidOptionalPatternProvider(): array
    {
        return [
            'static-segment' => ['/projects/{id?}/edit'],
            'required-parameter' => ['/archive/{year?}/{month}'],
        ];
    }

    public function testItGeneratesStaticPaths(): void
    {
        $pattern = new RoutePattern('/projects');

        self::assertSame('/projects', $pattern->generate());
        $root = new RoutePattern('/');

        self::assertSame('/', $root->generate());
    }

    public function testItGeneratesDynamicPaths(): void
    {
        $pattern = new RoutePattern('/projects/{id}/rooms/{room}');

        self::assertSame(
            '/projects/42/rooms/main%20hall',
            $pattern->generate([
                'id' => 42,
                'room' => 'main hall',
            ])
        );
    }

    public function testItGeneratesOptionalPaths(): void
    {
        $pattern = new RoutePattern('/archive/{year?}/{month?}');

        self::assertSame('/archive', $pattern->generate());
        self::assertSame('/archive/2026', $pattern->generate(['year' => 2026]));
        self::assertSame(
            '/archive/2026/12',
            $pattern->generate([
                'year' => 2026,
                'month' => 12,
            ])
        );
    }

    public function testItRejectsMissingParameters(): void
    {
        $pattern = new RoutePattern('/projects/{id}');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Missing route parameter: id');

        $pattern->generate();
    }

    public function testItRejectsSkippedOptionalParameters(): void
    {
        $pattern = new RoutePattern('/archive/{year?}/{month?}');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Optional route parameters cannot be skipped.');

        $pattern->generate(['month' => 12]);
    }

    public function testItRejectsUnknownGenerationParameters(): void
    {
        $pattern = new RoutePattern('/projects/{id}');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Unknown route parameter: name');

        $pattern->generate(['id' => 42, 'name' => 'test',]);
    }

    public function testItRespectsConstraintsWhenGeneratingPaths(): void
    {
        $pattern = new RoutePattern('/projects/{id}', ['id' => '[0-9]+']);

        self::assertSame('/projects/42', $pattern->generate(['id' => 42]));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Generated path does not match route pattern.');

        $pattern->generate(['id' => 'abc']);
    }

    #[DataProvider('invalidGenerationParameterProvider')]
    public function testItRejectsInvalidGenerationParameters(string $value): void
    {
        $pattern = new RoutePattern('/rooms/{room}');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Invalid route parameter: room');

        $pattern->generate(['room' => $value]);
    }

    /**
     * @return array<string, array{string}>
    */
    public static function invalidGenerationParameterProvider(): array
    {
        return [
            'empty' => [''],
            'slash' => ['room/library'],
            'backslash' => ['room\library'],
            'current-directory' => ['.'],
            'parent-directory' => ['..'],
            'control-character' => ["room\n"],
        ];
    }
}
