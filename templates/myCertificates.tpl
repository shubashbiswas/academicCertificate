{**
 * plugins/generic/academicCertificate/templates/myCertificates.tpl
 *
 * Role-aware My Certificates / Belgelerim page
 *}
{include file="frontend/components/header.tpl" pageTitle="plugins.generic.academicCertificate.myCertificates.title"}

<div class="page page_my_certificates acm:px-4 acm:py-8">
	<div class="acm:mx-auto acm:max-w-6xl acm:space-y-6">
		{* Page Hero Header *}
		<header class="acm:flex acm:flex-col acm:gap-4 acm:rounded-2xl acm:border acm:border-slate-200 acm:bg-white acm:p-6 acm:shadow-sm md:acm:flex-row md:acm:items-center md:acm:justify-between">
			<div class="acm:flex acm:items-start acm:gap-3.5">
				<div class="acm:grid acm:size-11 acm:shrink-0 acm:place-items-center acm:rounded-xl acm:bg-sky-700 acm:text-white" aria-hidden="true">
					<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
						<circle cx="12" cy="8" r="6" />
						<path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11" />
					</svg>
				</div>
				<div>
					<h1 id="acmMyCertHeading" class="acm:m-0 acm:text-2xl acm:font-bold acm:tracking-tight acm:text-slate-900">
						{translate key="plugins.generic.academicCertificate.myCertificates.title"}
					</h1>
					<p class="acm:mt-1 acm:mb-0 acm:text-sm acm:text-slate-600">
						{translate key="plugins.generic.academicCertificate.myCertificates.description"}
					</p>
				</div>
			</div>

			<div class="acm:flex acm:flex-wrap acm:items-center acm:gap-2">
				{if $hasDownloadableZip}
					<a href="{url page="certificate" op="downloadAllZip"}" class="acm:inline-flex acm:items-center acm:gap-2 acm:rounded-lg acm:bg-sky-700 acm:px-4 acm:py-2 acm:text-sm acm:font-semibold acm:text-white acm:no-underline hover:acm:bg-sky-800">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
							<polyline points="7 10 12 15 17 10" />
							<line x1="12" x2="12" y1="15" y2="3" />
						</svg>
						{translate key="plugins.generic.academicCertificate.myCertificates.downloadAllZip"}
					</a>
				{/if}
			</div>
		</header>

		{* Filter & Annual Summary Toolbar *}
		<div class="acm:flex acm:flex-col acm:gap-3 acm:rounded-xl acm:border acm:border-slate-200 acm:bg-slate-50 acm:p-4 sm:acm:flex-row sm:acm:items-center sm:acm:justify-between">
			<form class="acm:flex acm:flex-wrap acm:items-center acm:gap-2.5" method="get" action="{url page="certificate" op="myCertificates"}">
				<label for="typeFilter" class="acm:text-sm acm:font-semibold acm:text-slate-700">
					{translate key="plugins.generic.academicCertificate.myCertificates.filterType"}
				</label>
				<select name="type" id="typeFilter" onchange="this.form.submit()" class="acm:rounded-lg acm:border acm:border-slate-300 acm:bg-white acm:px-3 acm:py-1.5 acm:text-sm acm:text-slate-900">
					{foreach from=$certificateTypeOptions key=typeKey item=typeLabel}
						<option value="{$typeKey|escape}" {if $typeFilter == $typeKey}selected{/if}>{$typeLabel|escape}</option>
					{/foreach}
				</select>
			</form>

			{if $reviewYears && $reviewYears|@count > 0}
				<form class="acm:flex acm:flex-wrap acm:items-center acm:gap-2" method="get" action="{url page="certificate" op="downloadAnnualSummary"}" target="_blank">
					<label for="annualYear" class="acm:text-sm acm:font-semibold acm:text-slate-700">
						{translate key="plugins.generic.academicCertificate.myCertificates.annualSummaryLabel"}
					</label>
					<select name="year" id="annualYear" class="acm:rounded-lg acm:border acm:border-slate-300 acm:bg-white acm:px-2.5 acm:py-1.5 acm:text-sm acm:text-slate-900">
						{foreach from=$reviewYears item=yr}
							<option value="{$yr|escape}">{$yr|escape}</option>
						{/foreach}
					</select>
					<button type="submit" class="acm:inline-flex acm:cursor-pointer acm:items-center acm:rounded-lg acm:border acm:border-slate-300 acm:bg-white acm:px-3.5 acm:py-1.5 acm:text-sm acm:font-semibold acm:text-slate-800 hover:acm:bg-slate-100">
						{translate key="plugins.generic.academicCertificate.myCertificates.downloadAnnualSummary"}
					</button>
				</form>
			{/if}
		</div>

		{if $certificates|@count > 0}
			{capture assign=lblType}{translate key="plugins.generic.academicCertificate.myCertificates.certificateType"}{/capture}
			{capture assign=lblJournal}{translate key="plugins.generic.academicCertificate.myCertificates.journalName"}{/capture}
			{capture assign=lblDate}{translate key="plugins.generic.academicCertificate.myCertificates.dateIssued"}{/capture}
			{capture assign=lblNumber}{translate key="plugins.generic.academicCertificate.myCertificates.certificateNumber"}{/capture}
			{capture assign=lblTitle}{translate key="plugins.generic.academicCertificate.myCertificates.submissionTitle"}{/capture}
			{capture assign=lblCode}{translate key="plugins.generic.academicCertificate.myCertificates.certificateCode"}{/capture}
			{capture assign=lblStatus}{translate key="plugins.generic.academicCertificate.myCertificates.status"}{/capture}
			{capture assign=lblActions}{translate key="plugins.generic.academicCertificate.myCertificates.actions"}{/capture}

			<div class="acm-mycert-table-wrap acm:overflow-auto acm:rounded-xl acm:border acm:border-slate-200 acm:bg-white acm:shadow-sm" tabindex="0" role="region" aria-labelledby="acmMyCertHeading">
				<table class="certificate-list-table acm-mycert-table acm:m-0 acm:w-full acm:border-collapse acm:text-left acm:text-sm">
					<thead class="acm:sticky acm:top-0 acm:z-10 acm:bg-slate-50 acm:text-xs acm:font-semibold acm:uppercase acm:tracking-wide acm:text-slate-600">
						<tr class="acm:border-b acm:border-slate-200">
							<th scope="col" class="acm:px-4 acm:py-3">{$lblType|escape}</th>
							<th scope="col" class="acm:px-4 acm:py-3">{$lblJournal|escape}</th>
							<th scope="col" class="acm:px-4 acm:py-3">{$lblDate|escape}</th>
							<th scope="col" class="acm:px-4 acm:py-3">{$lblNumber|escape}</th>
							<th scope="col" class="acm:px-4 acm:py-3">{$lblTitle|escape}</th>
							<th scope="col" class="acm:px-4 acm:py-3">{$lblCode|escape}</th>
							<th scope="col" class="acm:px-4 acm:py-3">{$lblStatus|escape}</th>
							<th scope="col" class="acm:px-4 acm:py-3">{$lblActions|escape}</th>
						</tr>
					</thead>
					<tbody class="acm:divide-y acm:divide-slate-200">
						{foreach from=$certificates item=cert}
							<tr class="certificate-row certificate-row-{$cert.certificateType|escape} acm:transition-colors hover:acm:bg-slate-50">
								<td class="acm:px-4 acm:py-3.5 acm:align-middle" data-label="{$lblType|escape}">
									<span class="acm:inline-flex acm:items-center acm:rounded-full acm:px-2.5 acm:py-0.5 acm:text-xs acm:font-semibold {if $cert.certificateType == 'acceptance'}acm:bg-indigo-50 acm:text-indigo-800{elseif $cert.certificateType == 'author'}acm:bg-emerald-50 acm:text-emerald-800{elseif $cert.certificateType == 'editor'}acm:bg-amber-50 acm:text-amber-800{else}acm:bg-sky-50 acm:text-sky-800{/if}">
										{$cert.certificateTypeLabel|escape}
									</span>
								</td>
								<td class="acm:px-4 acm:py-3.5 acm:align-middle acm:font-medium acm:text-slate-900" data-label="{$lblJournal|escape}">{$cert.journalName|escape}</td>
								<td class="acm:px-4 acm:py-3.5 acm:align-middle acm:whitespace-nowrap acm:text-slate-600" data-label="{$lblDate|escape}">{$cert.dateIssued|escape}</td>
								<td class="acm:px-4 acm:py-3.5 acm:align-middle" data-label="{$lblNumber|escape}">
									{if $cert.certificateNumber}
										<code class="acm:rounded acm:bg-slate-100 acm:px-2 acm:py-0.5 acm:font-mono acm:text-xs acm:text-slate-800">{$cert.certificateNumber|escape}</code>
									{else}
										<span class="acm:text-slate-400">&mdash;</span>
									{/if}
								</td>
								<td class="acm:px-4 acm:py-3.5 acm:align-middle acm:text-slate-700" data-label="{$lblTitle|escape}">
									{if $cert.submissionTitle}
										{$cert.submissionTitle|escape}
									{else}
										<span class="certificate-privacy-hidden acm:text-xs acm:italic acm:text-slate-500">{translate key="plugins.generic.academicCertificate.myCertificates.titleHidden"}</span>
									{/if}
								</td>
								<td class="acm:px-4 acm:py-3.5 acm:align-middle" data-label="{$lblCode|escape}">
									{if $cert.certificateCode}
										<code class="acm:rounded acm:bg-slate-100 acm:px-2 acm:py-0.5 acm:font-mono acm:text-xs acm:text-slate-800">{$cert.certificateCode|escape}</code>
									{else}
										<span class="acm:text-slate-400">&mdash;</span>
									{/if}
								</td>
								<td class="acm:px-4 acm:py-3.5 acm:align-middle" data-label="{$lblStatus|escape}">
									<span class="certificate-status certificate-status-{$cert.status|escape} acm:inline-flex acm:items-center acm:rounded-full acm:px-2.5 acm:py-0.5 acm:text-xs acm:font-semibold {if $cert.status == 'revoked'}acm:bg-rose-50 acm:text-rose-800{elseif $cert.status == 'pending'}acm:bg-amber-50 acm:text-amber-800{else}acm:bg-emerald-50 acm:text-emerald-800{/if}">
										{$cert.statusLabel|escape}
									</span>
								</td>
								<td class="certificate-actions acm:px-4 acm:py-3.5 acm:align-middle" data-label="{$lblActions|escape}">
									<div class="acm:flex acm:flex-wrap acm:items-center acm:gap-1.5">
										{if $cert.canDownload && $cert.downloadUrl}
											<a href="{$cert.downloadUrl|escape}" class="certificate-download-btn acm:inline-flex acm:items-center acm:rounded-md acm:bg-sky-700 acm:px-2.5 acm:py-1 acm:text-xs acm:font-semibold acm:text-white acm:no-underline hover:acm:bg-sky-800" target="_blank">
												{translate key="plugins.generic.academicCertificate.downloadCertificate"}
											</a>
										{elseif $cert.status == 'pending'}
											<span class="certificate-pending-note acm:text-xs acm:italic acm:text-slate-500">{translate key="plugins.generic.academicCertificate.myCertificates.pendingIssuance"}</span>
										{/if}
										{if $cert.verifyUrl}
											<a href="{$cert.verifyUrl|escape}" class="certificate-verify-link acm:inline-flex acm:items-center acm:rounded-md acm:border acm:border-slate-300 acm:bg-white acm:px-2.5 acm:py-1 acm:text-xs acm:font-semibold acm:text-slate-700 acm:no-underline hover:acm:bg-slate-100" target="_blank" rel="noopener">
												{translate key="plugins.generic.academicCertificate.myCertificates.verifyLink"}
											</a>
										{/if}
										{if $cert.linkedInUrl}
											<a href="{$cert.linkedInUrl|escape}" class="certificate-linkedin-link acm:inline-flex acm:items-center acm:rounded-md acm:border acm:border-sky-600 acm:bg-white acm:px-2.5 acm:py-1 acm:text-xs acm:font-semibold acm:text-sky-700 acm:no-underline hover:acm:bg-sky-50" target="_blank" rel="noopener">
												{translate key="plugins.generic.academicCertificate.myCertificates.addToLinkedIn"}
											</a>
										{/if}
									</div>
								</td>
							</tr>
						{/foreach}
					</tbody>
				</table>
			</div>
		{else}
			<div class="no-certificates acm:flex acm:flex-col acm:items-center acm:justify-center acm:rounded-2xl acm:border acm:border-dashed acm:border-slate-300 acm:bg-slate-50 acm:px-6 acm:py-12 acm:text-center">
				<svg class="acm:mb-3 acm:text-slate-400" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<circle cx="12" cy="8" r="6" />
					<path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11" />
				</svg>
				<p class="acm:m-0 acm:text-sm acm:font-medium acm:text-slate-600">{translate key="plugins.generic.academicCertificate.myCertificates.noCertificates"}</p>
			</div>
		{/if}
	</div>
</div>

{include file="frontend/components/footer.tpl"}
