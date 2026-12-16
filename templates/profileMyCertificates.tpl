{**
 * Link to My Certificates / Belgelerim on the user profile page.
 *}
<div class="reviewer-certificate-profile-link acm:mb-6 acm:flex acm:flex-col acm:gap-2 acm:rounded-xl acm:border acm:border-slate-200 acm:bg-slate-50 acm:p-4 sm:acm:flex-row sm:acm:items-center sm:acm:justify-between">
	<p class="description acm:m-0 acm:text-sm acm:text-slate-600">
		{translate key="plugins.generic.academicCertificate.myCertificates.description"}
	</p>
	<a href="{url page="certificate" op="myCertificates"}" class="pkp_button acm:inline-flex acm:shrink-0 acm:items-center acm:rounded-lg acm:bg-sky-700 acm:px-4 acm:py-2 acm:text-sm acm:font-semibold acm:text-white acm:no-underline hover:acm:bg-sky-800">
		{translate key="plugins.generic.academicCertificate.myCertificates.title"}
	</a>
</div>
