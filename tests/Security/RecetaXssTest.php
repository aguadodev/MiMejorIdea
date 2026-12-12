<?php

namespace App\Tests\Security;

use App\Entity\Receta;
use App\Entity\User;
use App\Enum\Visibilidad;
use App\Tests\DatabaseWebTestCase;

/**
 * La elaboración y las notas de las recetas admiten HTML (TinyMCE): deben
 * sanearse con una lista blanca al guardar y al mostrar, sin perder el
 * formato legítimo.
 */
final class RecetaXssTest extends DatabaseWebTestCase
{
    private const PAYLOAD = '<p>Mezclar <strong>bien</strong></p>'
        . '<script>alert("xss")</script>'
        . '<img src="x" onerror="alert(1)">'
        . '<a href="javascript:alert(2)">enlace</a>'
        . '<iframe src="https://evil.example"></iframe>'
        . '<p onclick="alert(3)" style="position:fixed">texto</p>';

    public function testElaboracionYNotasSeSaneanAlGuardarDesdeFormulario(): void
    {
        $autor = $this->crearUsuario('autor@example.test');
        $this->client->loginUser($autor);

        $crawler = $this->client->request('GET', '/receta/new');
        self::assertResponseIsSuccessful();

        $form = $crawler->filter('form[name="receta"]')->form();
        $form['receta[titulo]'] = 'Receta con XSS';
        $form['receta[elaboracion]'] = self::PAYLOAD;
        $form['receta[notas]'] = self::PAYLOAD;
        $this->client->submit($form);
        self::assertResponseRedirects();

        $this->em->clear();
        $receta = $this->em->getRepository(Receta::class)->findOneBy(['titulo' => 'Receta con XSS']);
        self::assertNotNull($receta);
        foreach ([$receta->getElaboracion(), $receta->getNotas()] as $html) {
            $this->assertHtmlSeguro((string) $html);
            // El formato legítimo se conserva
            self::assertStringContainsString('<strong>bien</strong>', (string) $html);
        }
    }

    public function testElaboracionGuardadaAntesDelFiltroSeSaneaAlMostrar(): void
    {
        // Simula HTML malicioso ya almacenado en la base de datos
        $receta = $this->crearRecetaPublica($this->crearUsuario('autor@example.test'), self::PAYLOAD);

        // La receta es pública: se prueba como visitante anónimo
        $this->client->request('GET', '/receta/' . $receta->getId());

        self::assertResponseIsSuccessful();
        $html = $this->client->getCrawler()->filter('#receta-elaboracion')->html();
        $this->assertHtmlSeguro($html);
        self::assertStringContainsString('<strong>bien</strong>', $html);

        $this->client->request('GET', '/receta/' . $receta->getId() . '/cocina');
        self::assertResponseIsSuccessful();
        $this->assertHtmlSeguro($this->client->getCrawler()->filter('#elaboracion')->html());
    }

    public function testJsonDeRecetaDevuelveElaboracionSaneada(): void
    {
        $receta = $this->crearRecetaPublica($this->crearUsuario('autor@example.test'), self::PAYLOAD);

        $this->client->request('GET', '/receta/' . $receta->getId() . '/json');

        self::assertResponseIsSuccessful();
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        $this->assertHtmlSeguro($data['elaboracion']);
    }

    private function crearRecetaPublica(User $autor, string $elaboracion): Receta
    {
        $receta = (new Receta())
            ->setTitulo('Receta almacenada')
            ->setUser($autor)
            ->setVisibilidad(Visibilidad::PUBLICO)
            ->setElaboracion($elaboracion);

        $this->em->persist($receta);
        $this->em->flush();

        return $receta;
    }

    private function assertHtmlSeguro(string $html): void
    {
        $lower = strtolower($html);
        foreach (['<script', 'onerror', 'onclick', 'javascript:', '<iframe', 'style='] as $peligroso) {
            self::assertStringNotContainsString($peligroso, $lower, "El HTML contiene «{$peligroso}»: {$html}");
        }
    }
}
