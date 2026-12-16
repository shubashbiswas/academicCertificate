{**
 * plugins/generic/academicCertificate/templates/reviewerDashboard.tpl
 *
 * Copyright (c) 2024-2026
 * Distributed under the GNU GPL v3.
 *
 * Certificate download button for reviewer dashboard
 *}

{if $showCertificateButton && $certificateUrl}
	<div class="reviewer-certificate-section acm:my-5 acm:rounded-lg acm:border acm:border-sky-200 acm:bg-sky-50 acm:p-4">
		<h3 class="acm:mt-0 acm:mb-2 acm:text-base acm:font-bold acm:text-sky-800">
			<span class="fa fa-certificate acm:mr-2" aria-hidden="true"></span>
			{translate key="plugins.generic.academicCertificate.certificateAvailable"}
		</h3>
		<p class="acm:my-2 acm:text-sm acm:text-slate-700">
			{translate key="plugins.generic.academicCertificate.certificateAvailableDescription"}
		</p>
		<div class="acm:mt-3 acm:flex acm:flex-wrap acm:items-center acm:gap-2">
			<a href="{$certificateUrl}" class="pkp_button certificate-download-button acm:inline-flex acm:items-center acm:rounded acm:bg-sky-700 acm:px-4 acm:py-2 acm:text-sm acm:font-semibold acm:text-white acm:no-underline hover:acm:bg-sky-800" target="_blank">
				<span class="fa fa-download acm:mr-1.5" aria-hidden="true"></span>
				{translate key="plugins.generic.academicCertificate.downloadCertificate"}
			</a>
			{if $verifyUrl}
				<a href="{$verifyUrl|escape}" class="pkp_button certificate-verify-button acm:inline-flex acm:items-center acm:rounded acm:border acm:border-sky-700 acm:bg-white acm:px-4 acm:py-2 acm:text-sm acm:font-semibold acm:text-sky-700 acm:no-underline hover:acm:bg-sky-100" target="_blank" rel="noopener">
					<span class="fa fa-check-circle acm:mr-1.5" aria-hidden="true"></span>
					{translate key="plugins.generic.academicCertificate.verify.button"}
				</a>
			{/if}
		</div>
		{if !$certificateExists}
			<p class="description acm:mt-2.5 acm:text-xs acm:text-slate-600">
				{translate key="plugins.generic.academicCertificate.certificateWillBeGenerated"}
			</p>
		{/if}
		<p class="acm:mt-2.5 acm:mb-0 acm:text-sm">
			<a href="{url page="certificate" op="myCertificates"}" class="acm:text-sky-700 acm:underline">
				{translate key="plugins.generic.academicCertificate.myCertificates.viewAll"}
			</a>
		</p>
	</div>
{/if}
