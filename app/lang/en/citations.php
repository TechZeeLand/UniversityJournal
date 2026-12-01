<?php
// Phase 2C: references and "Cite this article". Edit together with lang/bn/citations.php.
return [
  'settings.tab.citations' => 'Citations',
  'set.h.cite_box' => 'Cite this article box',
  'set.cite_enabled' => 'Show “Cite this article” under articles', 'set.cite_enabled.hint' => 'Off = the box, the .bib/.ris downloads and the Google Scholar tags are all switched off.',
  'set.cite_apa' => 'APA 7th edition', 'set.cite_mla' => 'MLA 9th edition', 'set.cite_chicago' => 'Chicago (bibliography)',
  'set.cite_bibtex' => 'BibTeX (with .bib download)', 'set.cite_ris' => 'RIS (with .ris download; Zotero, Mendeley, EndNote)',
  'set.cite_container' => 'Journal / website name used in citations', 'set.cite_container.hint' => 'Empty = the site name (Settings > Branding).',
  'set.cite_container_bn' => 'Journal / website name in citations (Bangla)', 'set.cite_container_bn.hint' => 'Used only when the interface is in Bangla. Empty = the main name. Citation texts themselves stay in English style.',
  'set.cite_scholar_meta' => 'Add Google Scholar tags to public articles', 'set.cite_scholar_meta.hint' => 'Invisible tags in the page head that help Google Scholar and reference managers read the title, authors and date.',
  'set.h.cite_fields' => 'Writer fields',
  'set.doi_enabled' => 'Writers can add a DOI', 'set.refs_enabled' => 'Writers can add a list of references',
  'set.refs_max' => 'Most references per article',
  'set.cite_refs_in_magazine' => 'Print the references in the printed magazine too', 'set.cite_refs_in_magazine.hint' => 'Single article PDFs and print pages always include them. Off keeps the magazine pages shorter.',

  'cite.editor_title' => 'DOI and references (optional)',
  'cite.doi' => 'DOI', 'cite.doi_hint' => 'Only if this article has a DOI, for example 10.1234/abcd.5678. A https://doi.org/ address also works.',
  'cite.err_doi' => 'That is not a valid DOI. It starts with 10. and has a slash, for example 10.1234/abcd.5678.',
  'cite.refs' => 'References', 'cite.refs_hint' => 'One reference per line, up to {n}. Web addresses and DOIs become links. Numbers at the start of a line are removed because the list is numbered for you.',
  'cite.refs_title' => 'References',
  'cite.title' => 'Cite this article', 'cite.intro' => 'Copy a ready citation or download it for your reference manager. Check the details against your own style guide before you submit your work.',
  'cite.f_apa' => 'APA', 'cite.f_mla' => 'MLA', 'cite.f_chicago' => 'Chicago', 'cite.f_bibtex' => 'BibTeX', 'cite.f_ris' => 'RIS',
  'rev.f_doi' => 'DOI', 'rev.f_refs' => 'References',
];
