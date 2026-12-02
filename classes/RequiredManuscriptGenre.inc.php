<?php

/**
 * @file classes/RequiredManuscriptGenre.inc.php
 *
 * Distributed under the GNU GPL v3.
 *
 * @class RequiredManuscriptGenre
 * @brief Decides which file type ("genre") a submission must have before it
 *  can be submitted: the journal's Article Text. No OJS dependency, so it can
 *  be unit tested on its own; the plugin passes in the journal's enabled
 *  genres and the genre ids of the submission's files.
 *
 * Article Text is the genre with entry key SUBMISSION (registry/genres.xml).
 * The key stays when a journal renames the genre, e.g. to "Naskah Artikel".
 * A journal that deleted or disabled it falls back to its main manuscript
 * types: genres that are neither supplementary nor dependent. With neither,
 * any file is enough.
 */

class RequiredManuscriptGenre {

	/** Entry key of OJS's default Article Text genre */
	const ARTICLE_TEXT_KEY = 'SUBMISSION';

	/** @var array[] Genres that satisfy the requirement (any one of them) */
	private $_required;

	/**
	 * @param array[] $genres The journal's enabled genres, each
	 *  ['id' => int, 'key' => ?string, 'supplementary' => bool, 'dependent' => bool, 'name' => string]
	 */
	public function __construct(array $genres) {
		$articleText = array_filter($genres, function ($genre) {
			return strtoupper((string) ($genre['key'] ?? '')) === self::ARTICLE_TEXT_KEY;
		});
		if (!$articleText) {
			$articleText = array_filter($genres, function ($genre) {
				return empty($genre['supplementary']) && empty($genre['dependent']);
			});
		}
		$this->_required = array_values($articleText);
	}

	/**
	 * Whether a submission whose files have these genre ids may be submitted.
	 * @param array $fileGenreIds One entry per submission file (null when a
	 *  file has no genre yet)
	 * @return bool
	 */
	public function isSatisfied(array $fileGenreIds) {
		if (!$this->_required) return count($fileGenreIds) > 0;
		$required = array_map(function ($genre) {
			return (int) $genre['id'];
		}, $this->_required);
		foreach ($fileGenreIds as $genreId) {
			if ($genreId !== null && in_array((int) $genreId, $required, true)) return true;
		}
		return false;
	}

	/**
	 * Names of the required genres, quoted, for the message ("Article Text").
	 * Empty when any file is enough.
	 * @param string $separator Between several names
	 * @return string
	 */
	public function names($separator = ', ') {
		return implode($separator, array_map(function ($genre) {
			return '"' . trim((string) ($genre['name'] ?? '')) . '"';
		}, $this->_required));
	}
}
