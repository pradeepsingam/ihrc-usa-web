import {cmsState} from '../content';
import {managed} from '../lib/managedContent';
import { Page, Btn } from '../components/UI';
const editableCopy=managed("copy.NotFound","Not Found — headings and text","Page text",{
 "page-title-page-not-found": "Page Not Found",
 "page-introduction-the-page-you-requested-could-not-be-found": "The page you requested could not be found.",
 "text-explore-our-programs-or-return-to-the-home-page": "Explore our programs or return to the home page.",
 "text-explore-programs": "Explore Programs"
});


export default function NotFound() {
  if(cmsState.contentUnavailable)return <Page title="Temporarily unavailable" sub="We could not load this page right now."><p className="mb-5 text-slate-700">Please check your connection and try again.</p><button type="button" onClick={()=>window.location.reload()} className="rounded-full bg-navy px-6 py-3 font-semibold text-white">Try again</button></Page>;
  return <Page title={editableCopy["page-title-page-not-found"]} sub={editableCopy["page-introduction-the-page-you-requested-could-not-be-found"]}><p className="mb-5 text-slate-700">{editableCopy["text-explore-our-programs-or-return-to-the-home-page"]}</p><div className="flex flex-wrap gap-3"><Btn to="/">Home</Btn><Btn to="/programs" alt>{editableCopy["text-explore-programs"]}</Btn></div></Page>;
}
