{**
 * plugins/generic/academicCertificate/templates/verify.tpl
 *
 * Copyright (c) 2024-2026
 * Distributed under the GNU GPL v3.
 *
 * Certificate verification page
 *}
{include file="frontend/components/header.tpl" pageTitle="plugins.generic.academicCertificate.verify.title"}

<div class="page page_certificate_verify acm:px-4 acm:py-10">
	<div class="acm:mx-auto acm:max-w-2xl">
		<div class="acm:overflow-hidden acm:rounded-2xl acm:border acm:border-slate-200 acm:bg-white acm:shadow-md">
			<header class="acm:flex acm:items-center acm:gap-3 acm:border-b acm:border-slate-200 acm:bg-slate-50 acm:px-6 acm:py-5">
				<div class="acm:grid acm:size-10 acm:shrink-0 acm:place-items-center acm:rounded-xl acm:bg-sky-700 acm:text-white" aria-hidden="true">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
						<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10" />
						<path d="m9 12 2 2 4-4" />
					</svg>
				</div>
				<div>
					<h1 class="acm:m-0 acm:text-xl acm:font-bold acm:text-slate-900">{translate key="plugins.generic.academicCertificate.verify.title"}</h1>
					<p class="acm:mt-0.5 acm:mb-0 acm:text-xs acm:text-slate-600">{translate key="plugins.generic.academicCertificate.verify.description"}</p>
				</div>
			</header>

			<div class="acm:p-6">
				{if $certificateCode}
					{* Verification result for certificate accessed via QR code or manual lookup *}
					{if $isValid}
						<div class="acm:rounded-xl acm:border acm:border-emerald-200 acm:bg-emerald-50 acm:p-5 acm:text-emerald-950">
							<div class="acm:flex acm:items-center acm:gap-2.5">
								<svg class="acm:shrink-0 acm:text-emerald-700" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
									<circle cx="12" cy="12" r="10" />
									<path d="m9 12 2 2 4-4" />
								</svg>
								<h2 class="acm:m-0 acm:text-lg acm:font-bold acm:text-emerald-900">{translate key="plugins.generic.academicCertificate.verify.valid"}</h2>
							</div>

							<dl class="acm:mt-4 acm:mb-0 acm:grid acm:grid-cols-1 acm:gap-3 acm:rounded-lg acm:border acm:border-emerald-200 acm:bg-white acm:p-4 sm:acm:grid-cols-2">
								{if $certificateTypeLabel}
									<div>
										<dt class="acm:text-xs acm:font-semibold acm:uppercase acm:tracking-wide acm:text-slate-500">{translate key="plugins.generic.academicCertificate.myCertificates.certificateType"}</dt>
										<dd class="acm:m-0 acm:mt-0.5 acm:text-sm acm:font-semibold acm:text-slate-900">{$certificateTypeLabel|escape}</dd>
									</div>
								{/if}
								{if $certificateNumber}
									<div>
										<dt class="acm:text-xs acm:font-semibold acm:uppercase acm:tracking-wide acm:text-slate-500">{translate key="plugins.generic.academicCertificate.myCertificates.certificateNumber"}</dt>
										<dd class="acm:m-0 acm:mt-0.5"><code class="acm:rounded acm:bg-slate-100 acm:px-2 acm:py-0.5 acm:font-mono acm:text-xs acm:text-slate-800">{$certificateNumber|escape}</code></dd>
									</div>
								{/if}
								<div>
									<dt class="acm:text-xs acm:font-semibold acm:uppercase acm:tracking-wide acm:text-slate-500">{translate key="plugins.generic.academicCertificate.verify.certificateCode"}</dt>
									<dd class="acm:m-0 acm:mt-0.5"><code class="acm:rounded acm:bg-slate-100 acm:px-2 acm:py-0.5 acm:font-mono acm:text-xs acm:text-slate-800">{$certificateCode|escape}</code></dd>
								</div>
								<div>
									<dt class="acm:text-xs acm:font-semibold acm:uppercase acm:tracking-wide acm:text-slate-500">{translate key="plugins.generic.academicCertificate.registry.recipient"}</dt>
									<dd class="acm:m-0 acm:mt-0.5 acm:text-sm acm:font-semibold acm:text-slate-900">{$reviewerName|escape}</dd>
								</div>
								<div>
									<dt class="acm:text-xs acm:font-semibold acm:uppercase acm:tracking-wide acm:text-slate-500">{translate key="plugins.generic.academicCertificate.verify.journalName"}</dt>
									<dd class="acm:m-0 acm:mt-0.5 acm:text-sm acm:text-slate-800">{$journalName|escape}</dd>
								</div>
								<div>
									<dt class="acm:text-xs acm:font-semibold acm:uppercase acm:tracking-wide acm:text-slate-500">{translate key="plugins.generic.academicCertificate.verify.dateIssued"}</dt>
									<dd class="acm:m-0 acm:mt-0.5 acm:text-sm acm:text-slate-800">{$dateIssued|escape}</dd>
								</div>
								{if $submissionTitle}
									<div class="sm:acm:col-span-2">
										<dt class="acm:text-xs acm:font-semibold acm:uppercase acm:tracking-wide acm:text-slate-500">{translate key="plugins.generic.academicCertificate.myCertificates.submissionTitle"}</dt>
										<dd class="acm:m-0 acm:mt-0.5 acm:text-sm acm:text-slate-800">{$submissionTitle|escape}</dd>
									</div>
								{/if}
							</dl>
						</div>
					{elseif $isRevoked}
						<div class="acm:rounded-xl acm:border acm:border-rose-200 acm:bg-rose-50 acm:p-5 acm:text-rose-950">
							<div class="acm:flex acm:items-center acm:gap-2.5">
								<svg class="acm:shrink-0 acm:text-rose-700" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
									<circle cx="12" cy="12" r="10" />
									<line x1="15" x2="9" y1="9" y2="15" />
									<line x1="9" x2="15" y1="9" y2="15" />
								</svg>
								<h2 class="acm:m-0 acm:text-lg acm:font-bold acm:text-rose-900">{translate key="plugins.generic.academicCertificate.verify.revokedTitle"}</h2>
							</div>
							<p class="acm:mt-2 acm:text-sm">{translate key="plugins.generic.academicCertificate.verify.revokedDescription"}</p>
							<div class="acm:mt-3 acm:flex acm:flex-wrap acm:gap-4 acm:rounded-lg acm:border acm:border-rose-200 acm:bg-white acm:p-3 acm:text-sm">
								{if $certificateNumber}
									<div><strong>{translate key="plugins.generic.academicCertificate.myCertificates.certificateNumber"}:</strong> <code class="acm:rounded acm:bg-slate-100 acm:px-1.5 acm:py-0.5 acm:font-mono acm:text-xs">{$certificateNumber|escape}</code></div>
								{/if}
								<div><strong>{translate key="plugins.generic.academicCertificate.verify.certificateCode"}:</strong> <code class="acm:rounded acm:bg-slate-100 acm:px-1.5 acm:py-0.5 acm:font-mono acm:text-xs">{$certificateCode|escape}</code></div>
							</div>
						</div>
					{else}
						<div class="acm:rounded-xl acm:border acm:border-rose-200 acm:bg-rose-50 acm:p-5 acm:text-rose-950">
							<div class="acm:flex acm:items-center acm:gap-2.5">
								<svg class="acm:shrink-0 acm:text-rose-700" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
									<circle cx="12" cy="12" r="10" />
									<line x1="12" x2="12" y1="8" y2="12" />
									<line x1="12" x2="12.01" y1="16" y2="16" />
								</svg>
								<h2 class="acm:m-0 acm:text-lg acm:font-bold acm:text-rose-900">{translate key="plugins.generic.academicCertificate.verify.invalid"}</h2>
							</div>
							<p class="acm:mt-2 acm:mb-0 acm:text-sm">{translate key="plugins.generic.academicCertificate.verify.invalidDescription"}</p>
						</div>
					{/if}
				{else}
					{* Manual verification form *}
					<form method="get" action="{url page="certificate" op="verify"}" class="acm:space-y-4">
						<div>
							<label for="code" class="acm:mb-1.5 acm:block acm:text-sm acm:font-semibold acm:text-slate-800">{translate key="plugins.generic.academicCertificate.verify.code"}</label>
							<input type="text" id="code" name="code" class="acm:w-full acm:rounded-lg acm:border acm:border-slate-300 acm:px-3.5 acm:py-2.5 acm:font-mono acm:text-sm acm:text-slate-900 acm:uppercase focus:acm:border-sky-600 focus:acm:outline-none" placeholder="e.g. A1B2C3D4E5F60001" required maxlength="32" pattern="[A-Fa-f0-9]{ldelim}8,32{rdelim}" />
						</div>
						<button type="submit" class="acm:inline-flex acm:cursor-pointer acm:items-center acm:gap-2 acm:rounded-lg acm:border-0 acm:bg-sky-700 acm:px-5 acm:py-2.5 acm:text-sm acm:font-semibold acm:text-white hover:acm:bg-sky-800">
							{translate key="plugins.generic.academicCertificate.verify.button"}
						</button>
					</form>
				{/if}
			</div>
		</div>
	</div>
</div>

{include file="frontend/components/footer.tpl"}
