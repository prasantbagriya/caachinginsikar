import { createInertiaApp } from "@inertiajs/react";
import createServer from "@inertiajs/react/server";
import ReactDOMServer from "react-dom/server";
import { jsx } from "react/jsx-runtime";
//#region node_modules/laravel-vite-plugin/inertia-helpers/index.js
async function resolvePageComponent(path, pages) {
	for (const p of Array.isArray(path) ? path : [path]) {
		const page = pages[p];
		if (typeof page === "undefined") continue;
		return typeof page === "function" ? page() : page;
	}
	throw new Error(`Page not found: ${path}`);
}
//#endregion
//#region resources/js/ssr.jsx
var appName = "coachingsinsikar";
createServer((page) => createInertiaApp({
	page,
	render: ReactDOMServer.renderToString,
	title: (title) => title ? `${title} | ${appName}` : appName,
	resolve: (name) => resolvePageComponent([`./Pages/${name}.jsx`, `./Pages/${name}.tsx`], /* #__PURE__ */ Object.assign({
		"./Pages/Admin/Authors/AuthorForm.tsx": () => import("./assets/AuthorForm-sx1aiIhS.js"),
		"./Pages/Admin/Authors/Edit.jsx": () => import("./assets/Edit-CJDIUyZT.js"),
		"./Pages/Admin/Authors/Index.jsx": () => import("./assets/Index-c-jLhfXt.js"),
		"./Pages/Admin/Authors/New.jsx": () => import("./assets/New-Bgtp5Muj.js"),
		"./Pages/Admin/Bing/Index.jsx": () => import("./assets/Index-CdLt_ftd.js"),
		"./Pages/Admin/Businesses/Index.jsx": () => import("./assets/Index-BPKUK17u.js"),
		"./Pages/Admin/Categories/Index.jsx": () => import("./assets/Index-DRJ00CKF.js"),
		"./Pages/Admin/Communities/Edit.jsx": () => import("./assets/Edit-Bfgyz999.js"),
		"./Pages/Admin/Communities/Index.jsx": () => import("./assets/Index-CIbUAqyD.js"),
		"./Pages/Admin/CommunityPosts/Index.jsx": () => import("./assets/Index-CMpt-3rK.js"),
		"./Pages/Admin/ContactMessages/Index.jsx": () => import("./assets/Index-ERpzEL1k.js"),
		"./Pages/Admin/DeleteButton.jsx": () => import("./assets/DeleteButton-4pbNZztV.js"),
		"./Pages/Admin/Facebook/Index.jsx": () => import("./assets/Index-C6wXuoHk.js"),
		"./Pages/Admin/Index.jsx": () => import("./assets/Index-KsMjhgvh.js"),
		"./Pages/Admin/Inquiries/Index.jsx": () => import("./assets/Index-CF_HyXk8.js"),
		"./Pages/Admin/Instagram/Index.jsx": () => import("./assets/Index-DbzW4ko2.js"),
		"./Pages/Admin/LinkedIn/Index.jsx": () => import("./assets/Index-Ug2RAOH9.js"),
		"./Pages/Admin/Media/Index.jsx": () => import("./assets/Index-B0In0iVL.js"),
		"./Pages/Admin/Newsletters/Index.jsx": () => import("./assets/Index-B1zBihxS.js"),
		"./Pages/Admin/Pages/Index.jsx": () => import("./assets/Index-CXsc3_Aw.js"),
		"./Pages/Admin/Pinterest/Index.jsx": () => import("./assets/Index-C87maKi5.js"),
		"./Pages/Admin/PostForm.tsx": () => import("./assets/PostForm-CcpSuZ_k.js"),
		"./Pages/Admin/Posts/Edit.jsx": () => import("./assets/Edit-D6GR9dIk.js"),
		"./Pages/Admin/Posts/New.jsx": () => import("./assets/New-DwIcMoGt.js"),
		"./Pages/Admin/SearchConsole/Index.jsx": () => import("./assets/Index-B45Dud7u.js"),
		"./Pages/Admin/SearchConsole/PageSpeedTab.jsx": () => import("./assets/PageSpeedTab-B5EvAVKb.js"),
		"./Pages/Admin/SeoAudit/Index.jsx": () => import("./assets/Index-C8pZozSY.js"),
		"./Pages/Admin/Settings/Navigation.jsx": () => import("./assets/Navigation-CAlTSoNq.js"),
		"./Pages/Admin/Settings/Slider.jsx": () => import("./assets/Slider-ClmoiPoe.js"),
		"./Pages/Admin/Stories/Edit.jsx": () => import("./assets/Edit-CqvBGEX5.js"),
		"./Pages/Admin/Stories/Index.jsx": () => import("./assets/Index-DqwgcVh32.js"),
		"./Pages/Admin/Stories/New.jsx": () => import("./assets/New-BgaFIdQM.js"),
		"./Pages/Admin/Stories/StoryForm.tsx": () => import("./assets/StoryForm-noDdkh5v.js"),
		"./Pages/Admin/Users/Index.jsx": () => import("./assets/Index-O78lSzVP2.js"),
		"./Pages/Admin/X/Index.jsx": () => import("./assets/Index-C85Dufwz.js"),
		"./Pages/Admin/components/MediaPicker.tsx": () => import("./assets/MediaPicker-D2BGZn8r.js").then((n) => n.n),
		"./Pages/Auth/ConfirmPassword.jsx": () => import("./assets/ConfirmPassword-BtzVBKFt.js"),
		"./Pages/Auth/ForgotPassword.jsx": () => import("./assets/ForgotPassword-CquBDvO2.js"),
		"./Pages/Auth/Login.jsx": () => import("./assets/Login-Bq4u_W1W.js"),
		"./Pages/Auth/Register.jsx": () => import("./assets/Register-DXounbxR.js"),
		"./Pages/Auth/ResetPassword.jsx": () => import("./assets/ResetPassword-yNDXdGdp.js"),
		"./Pages/Auth/VerifyEmail.jsx": () => import("./assets/VerifyEmail-CFMQNr42.js"),
		"./Pages/Author/Index.jsx": () => import("./assets/Index-BqVuiKVy.js"),
		"./Pages/Author/Show.jsx": () => import("./assets/Show-a3ug2n_4.js"),
		"./Pages/Blog/Index.jsx": () => import("./assets/Index-DohMttE0.js"),
		"./Pages/Blog/Show.jsx": () => import("./assets/Show-BkZu9_4f.js"),
		"./Pages/Business/Create.jsx": () => import("./assets/Create-CVP5ROiQ.js"),
		"./Pages/Business/Edit.jsx": () => import("./assets/Edit-DZWAkf8U.js"),
		"./Pages/Category/Index.jsx": () => import("./assets/Index-CGORksPg.js"),
		"./Pages/Category/Show.jsx": () => import("./assets/Show-DHlMjnRS.js"),
		"./Pages/Community/Create.jsx": () => import("./assets/Create-DUg4MXRh.js"),
		"./Pages/Community/Edit.jsx": () => import("./assets/Edit-K_6Y5TbH.js"),
		"./Pages/Community/Feed.jsx": () => import("./assets/Feed-CGE1jJDM.js"),
		"./Pages/Community/ModQueue.jsx": () => import("./assets/ModQueue-CAMu-QSu.js"),
		"./Pages/Community/Show.jsx": () => import("./assets/Show-DOEBPVsG.js"),
		"./Pages/Dashboard.jsx": () => import("./assets/Dashboard-J4_qYs5p.js"),
		"./Pages/HomeComponents/BlogSection.jsx": () => import("./assets/BlogSection-CJw-e--Q.js"),
		"./Pages/HomeComponents/CategorySection.jsx": () => import("./assets/CategorySection-CRSHMZdx.js"),
		"./Pages/HomeComponents/CommunityFeedSection.jsx": () => import("./assets/CommunityFeedSection-CZ-jBQJ0.js"),
		"./Pages/HomeComponents/FAQSection.jsx": () => import("./assets/FAQSection-Cy5NMywx.js"),
		"./Pages/HomeComponents/InstitutesSection.jsx": () => import("./assets/InstitutesSection-D_benshU.js"),
		"./Pages/HomeComponents/SeoContent.jsx": () => import("./assets/SeoContent-DPCjOgs2.js"),
		"./Pages/HomeComponents/StoriesSection.jsx": () => import("./assets/StoriesSection-De1teEIw.js"),
		"./Pages/HomeComponents/TrustMarquee.jsx": () => import("./assets/TrustMarquee-CfkZIMCI.js"),
		"./Pages/HomeComponents/utils.jsx": () => import("./assets/utils-o_ZDgWvM.js"),
		"./Pages/Post/Create.jsx": () => import("./assets/Create-CrKX1KFZ.js"),
		"./Pages/Post/Show.jsx": () => import("./assets/Show-BtKJpict.js"),
		"./Pages/Profile/Edit.jsx": () => import("./assets/Edit-8oZHpQaF.js"),
		"./Pages/Profile/Partials/DeleteUserForm.jsx": () => import("./assets/DeleteUserForm-BZsvAeJc.js"),
		"./Pages/Profile/Partials/UpdatePasswordForm.jsx": () => import("./assets/UpdatePasswordForm-CmV7IDjr.js"),
		"./Pages/Profile/Partials/UpdateProfileInformationForm.jsx": () => import("./assets/UpdateProfileInformationForm-CZotJ9Ry.js"),
		"./Pages/Reviews/Index.tsx": () => import("./assets/Index-AinOUoy7.js"),
		"./Pages/Reviews/components/AiSearchModal.tsx": () => import("./assets/AiSearchModal-XXDNlCFr.js"),
		"./Pages/Reviews/components/BusinessCard.tsx": () => import("./assets/BusinessCard-BG7Cs8Uk.js"),
		"./Pages/Reviews/components/BusinessProfileView.tsx": () => import("./assets/BusinessProfileView-CgY0KjXw.js"),
		"./Pages/Reviews/components/CategoryGrid.tsx": () => import("./assets/CategoryGrid-DZLaknX_.js"),
		"./Pages/Reviews/components/HeroSection.tsx": () => import("./assets/HeroSection-aL2XIfb9.js"),
		"./Pages/Reviews/components/SubmitReviewModal.tsx": () => import("./assets/SubmitReviewModal-CndMmpcR.js"),
		"./Pages/Search/Index.jsx": () => import("./assets/Index-Cm7hVsXw.js"),
		"./Pages/Static/About.jsx": () => import("./assets/About-Dh7o144a.js"),
		"./Pages/Static/Contact.jsx": () => import("./assets/Contact-C2IzeOCn.js"),
		"./Pages/Static/CustomPage.jsx": () => import("./assets/CustomPage-NOgJyF_k.js"),
		"./Pages/Static/EditorialPolicy.jsx": () => import("./assets/EditorialPolicy-l2PT-qsk.js"),
		"./Pages/Static/FactCheckingPolicy.jsx": () => import("./assets/FactCheckingPolicy-D1E52qSF.js"),
		"./Pages/Static/Privacy.jsx": () => import("./assets/Privacy-B4Qp4xRq.js"),
		"./Pages/Static/Terms.jsx": () => import("./assets/Terms-odzsPAmX.js"),
		"./Pages/Story/Index.jsx": () => import("./assets/Index-csw_wUXS.js"),
		"./Pages/User/Show.jsx": () => import("./assets/Show-SoewdxF2.js"),
		"./Pages/Welcome.jsx": () => import("./assets/Welcome-BQ6cp-_Z.js")
	})),
	setup({ App, props }) {
		return /* @__PURE__ */ jsx(App, { ...props });
	}
}));
//#endregion
export {};
