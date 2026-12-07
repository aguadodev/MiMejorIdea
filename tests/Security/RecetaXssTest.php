<?php

namespace App\Tests\Security;

use App\Entity\Receta;
use App\Entity\User;
use App\Tests\DatabaseWebTestCase;

/**
 * Las notas de las recetas admiten HTML (TinyMCE): debe sanearse con una
 * lista blanca al guardar y al mostrar, sin perder el formato legítimo.
 */
final class RecetaXssTest extends DatabaseWebTestCase
{
    private const PAYLOAD = '<p>Mezclar <strong>bien</strong></p>'
        . '<script>alert("xss")</script>'
        . '<img src="x" onerror="alert(1)">'
        . '<a href="javascript:alert(2)">enlace</a>'
        . '<iframe src="https://evil.example"></iframe>'
        . '<p onclick="alert(3)" style="position:fixed">texto</p>';

    public function testNotasSeSaneanAlGuardarDesdeFormulario(): void
    {
        $autor = $this->crearUsuario('autor@example.test');
        $this->client->loginUser($autor);

        $crawler = $this->client->request('GET', '/receta/new');
        self::assertResponseIsSuccessful();

        $form = $crawler->filter('form[name="receta"]')->form();
        $form['receta[titulo]'] = 'Receta con XSS';
        $form['receta[notas]'] = self::PAYLOAD;
        $this->client->submit($form);
        self::assertResponseRedirects();

        $this->em->clear();
        $receta = $this->em->getRepository(Receta::class)->findOneBy(['titulo' => 'Receta con XSS']);
        self::assertNotNull($receta);
        $this->assertHtmlSeguro((string) $receta->getNotas());
        // El formato legítimo se conserva
        self::assertStringContainsString('<strong>bien</strong>', (string) $receta->getNotas());
    }

    public function testNotasGuardadasAntesDelFiltroSeSaneanAlMostrar(): void
    {
        // Simula HTML malicioso ya almacenado en la base de datos
        $receta = $this->crearRecetaConNotas($this->crearUsuario('autor@example.test'), self::PAYLOAD);

        // La ficha de receta es pública: se prueba como visitante anónimo
        $this->client->request('GET', '/receta/' . $receta->getId());

        self::assertResponseIsSuccessful();
        $notas = $this->client->getCrawler()->filterXPath('//th[text()="Notas"]/following-sibling::td')->html();
        $this->assertHtmlSeguro($notas);
        self::assertStringContainsString('<strong>bien</strong>', $notas);
    }

    public function testJsonDeRecetaDevuelveNotasSaneadas(): void
    {
        $receta = $this->crearRecetaConNotas($this->crearUsuario('autor@example.test'), self::PAYLOAD);

        $this->client->request('GET', '/receta/' . $receta->getId() . '/json');

        self::assertResponseIsSuccessful();
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        $this->assertHtmlSeguro($data['notas']);
    }

    private function crearRecetaConNotas(User $autor, string $notas): Receta
    {
        $receta = new Receta();
        $receta->setTitulo('Receta almacenada');
        $receta->setUser($autor);
        $receta->setNotas($notas);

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
