{**
 * plugins/generic/academicCertificate/templates/certificateStudio.tpl
 *
 * Copyright (c) 2024-2026
 * Distributed under the GNU GPL v3.
 *
 * Dedicated backend page for Academic Certificate Studio (OJS 3.5 LTS)
 *}
{extends file="layouts/backend.tpl"}

{block name="page"}
	<h1 class="app__pageHeading">
		{translate key="plugins.generic.academicCertificate.studio.title"}
	</h1>

	<div class="acm-standalone-page" v-pre>
		{$studioContent nofilter}
	</div>
{/block}
