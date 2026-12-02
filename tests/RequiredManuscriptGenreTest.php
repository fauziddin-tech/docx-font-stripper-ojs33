<?php

use PHPUnit\Framework\TestCase;

class RequiredManuscriptGenreTest extends TestCase {

	/** OJS 3.3 default genres (registry/genres.xml), ids as on a new journal */
	private function defaultGenres(): array {
		return [
			$this->genre(1, 'SUBMISSION', false, false, 'Article Text'),
			$this->genre(2, 'RESEARCHINSTRUMENT', true, false, 'Research Instrument'),
			$this->genre(3, 'RESEARCHMATERIALS', true, false, 'Research Materials'),
			$this->genre(9, 'MULTIMEDIA', true, true, 'Multimedia'),
			$this->genre(10, 'IMAGE', false, true, 'Image'),
			$this->genre(11, 'STYLE', false, true, 'HTML Stylesheet'),
			$this->genre(12, 'OTHER', true, false, 'Other'),
		];
	}

	private function genre(int $id, ?string $key, bool $supplementary, bool $dependent, string $name): array {
		return ['id' => $id, 'key' => $key, 'supplementary' => $supplementary, 'dependent' => $dependent, 'name' => $name];
	}

	public function testArticleTextFileSatisfies(): void {
		$rule = new RequiredManuscriptGenre($this->defaultGenres());
		$this->assertTrue($rule->isSatisfied([1]));
		$this->assertTrue($rule->isSatisfied([12, 1]));
		$this->assertTrue($rule->isSatisfied(['1']));
	}

	public function testNoFilesDoNotSatisfy(): void {
		$this->assertFalse((new RequiredManuscriptGenre($this->defaultGenres()))->isSatisfied([]));
	}

	public function testOtherFileTypesDoNotSatisfy(): void {
		$rule = new RequiredManuscriptGenre($this->defaultGenres());
		$this->assertFalse($rule->isSatisfied([12]));
		$this->assertFalse($rule->isSatisfied([2, 3, 10]));
		$this->assertFalse($rule->isSatisfied([null]));
	}

	public function testOnlyArticleTextIsRequiredEvenWithOtherMainTypes(): void {
		$genres = $this->defaultGenres();
		$genres[] = $this->genre(20, 'TITLEPAGE', false, false, 'Title Page');
		$rule = new RequiredManuscriptGenre($genres);
		$this->assertFalse($rule->isSatisfied([20]));
		$this->assertSame('"Article Text"', $rule->names());
	}

	public function testRenamedArticleTextKeepsItsKey(): void {
		$rule = new RequiredManuscriptGenre([$this->genre(7, 'SUBMISSION', false, false, 'Naskah Artikel')]);
		$this->assertTrue($rule->isSatisfied([7]));
		$this->assertSame('"Naskah Artikel"', $rule->names());
	}

	public function testWithoutArticleTextAnyMainManuscriptTypeSatisfies(): void {
		$rule = new RequiredManuscriptGenre([
			$this->genre(30, null, false, false, 'Naskah'),
			$this->genre(31, 'TITLE', false, false, 'Halaman Judul'),
			$this->genre(32, 'OTHER', true, false, 'Lainnya'),
			$this->genre(33, 'IMAGE', false, true, 'Gambar'),
		]);
		$this->assertTrue($rule->isSatisfied([31]));
		$this->assertFalse($rule->isSatisfied([32, 33]));
		$this->assertSame('"Naskah" atau "Halaman Judul"', $rule->names(' atau '));
	}

	public function testWithoutAnyMainTypeAnyFileSatisfies(): void {
		$rule = new RequiredManuscriptGenre([$this->genre(40, 'OTHER', true, false, 'Other')]);
		$this->assertTrue($rule->isSatisfied([40]));
		$this->assertFalse($rule->isSatisfied([]));
		$this->assertSame('', $rule->names());
	}
}
