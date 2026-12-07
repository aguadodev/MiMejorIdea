<?php

namespace App\Tests\Cancionero;

use App\Entity\TemaEnlace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TemaEnlaceTest extends TestCase
{
    public static function urls(): iterable
    {
        yield 'watch' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'];
        yield 'watch con más parámetros' => ['https://youtube.com/watch?list=PL1&v=dQw4w9WgXcQ&t=42', 'dQw4w9WgXcQ'];
        yield 'móvil' => ['https://m.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'];
        yield 'corto' => ['https://youtu.be/dQw4w9WgXcQ?si=abc', 'dQw4w9WgXcQ'];
        yield 'shorts' => ['https://www.youtube.com/shorts/dQw4w9WgXcQ', 'dQw4w9WgXcQ'];
        yield 'embed' => ['https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', 'dQw4w9WgXcQ'];
        yield 'otro dominio' => ['https://vimeo.com/123456', null];
        yield 'dominio parecido' => ['https://youtube.com.evil.example/watch?v=dQw4w9WgXcQ', null];
        yield 'id con caracteres raros' => ['https://youtu.be/"><script>', null];
        yield 'id de longitud incorrecta' => ['https://www.youtube.com/watch?v=abc', null];
        yield 'v como array' => ['https://www.youtube.com/watch?v[]=dQw4w9WgXcQ', null];
        yield 'canal' => ['https://www.youtube.com/@canal', null];
    }

    #[DataProvider('urls')]
    public function testYoutubeId(string $url, ?string $esperado): void
    {
        self::assertSame($esperado, (new TemaEnlace())->setUrl($url)->getYoutubeId());
    }

    public function testEtiquetaVisibleUsaDescripcionODominio(): void
    {
        $enlace = (new TemaEnlace())->setUrl('https://www.ultimate-guitar.com/tab/123');
        self::assertSame('www.ultimate-guitar.com', $enlace->getEtiquetaVisible());

        $enlace->setDescripcion('Acordes UG');
        self::assertSame('Acordes UG', $enlace->getEtiquetaVisible());
    }
}
