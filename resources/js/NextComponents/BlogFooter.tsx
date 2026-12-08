// @ts-nocheck
"use client"

import React, { useState } from "react"

import { Instagram, Twitter, Linkedin, Youtube, Facebook, Pinterest, Tumblr } from "./BrandIcons"

import { usePage } from '@inertiajs/react';

function FooterCore({ global_nav: passedNav }: { global_nav?: any }) {
  const pathname = typeof window !== 'undefined' ? window.location.pathname : '';
  const [email, setEmail] = useState("");
  const global_nav = passedNav || [];

  // Don't render the public footer in the admin panel
  if (pathname?.startsWith('/blog/admin')) {
    return null;
  }

  const getLinkHref = (page) => {
    if (!page) return '#';
    if (page.startsWith('http://') || page.startsWith('https://')) return page;
    if (page.startsWith('/')) return page;
    const basePath = typeof window !== 'undefined' && window.BASE_PATH ? window.BASE_PATH : '';
    if (page === 'landing') return basePath + '/';
    return basePath + '/' + page;
  };

  const dynamicLinks = (global_nav && global_nav.length > 0)
    ? global_nav.filter(n => n.show_in_footer).map(n => ({ label: n.name, page: n.url }))
    : [
        { label: "Home", page: "landing" },
        { label: "Blog", page: "blog" },
        { label: "About Us", page: "about" },
        { label: "Contact Us", page: "contact" },
        { label: "Explore Institutes", page: "business" }
      ];

  const footerSections = [
    {
      title: "Navigation",
      links: dynamicLinks
    },
    {
      title: "Legal & Policies",
      links: [
        { label: "Privacy Policy", page: "privacy" },
        { label: "Editorial Policy", page: "editorial-policy" },
        { label: "Fact-Checking", page: "fact-checking-policy" },
        { label: "Terms & Conditions", page: "terms" }
      ]
    }
  ]

  return (
    <footer className="relative bg-slate-900 text-slate-300 pt-10 pb-10 overflow-hidden w-full border-t border-slate-800">
      {/* Decorative gradient element */}
      <div className="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-blue-600 via-amber-500 to-blue-600"></div>
      <div className="absolute top-0 left-1/2 -translate-x-1/2 w-3/4 h-32 bg-blue-500/10 blur-[100px] rounded-full pointer-events-none"></div>

      <div className="w-full max-w-7xl mx-auto relative z-10 px-5">
        <div className="grid grid-cols-2 md:grid-cols-2 lg:grid-cols-5 gap-y-10 gap-x-6 lg:gap-12 mb-16">

          <div className="col-span-2 md:col-span-2 lg:col-span-2 space-y-8">
            <a href={getLinkHref('landing')} className="flex items-center space-x-3 group cursor-pointer no-underline">
              <div className="w-12 h-12 bg-white rounded-xl flex items-center justify-center shadow-lg group-hover:scale-105 transition-transform overflow-hidden p-1">
                <img loading="lazy" decoding="async" fetchPriority="low" src={(typeof window !== 'undefined' && window.BASE_PATH ? window.BASE_PATH : '') + "/uploads/logo.webp"} alt="Coaching Sikar Logo" width="32" height="32" className="w-full h-full object-contain" />
              </div>
              <span className="text-3xl font-extrabold text-white tracking-tight bg-clip-text text-transparent bg-gradient-to-r from-white to-slate-400">Coaching Sikar</span>
            </a>

            <p className="text-slate-200 text-sm leading-relaxed max-w-sm">
              Your ultimate guide to finding the best coaching institutes. Explore, compare, and make the right choice for your future.
            </p>

            <div className="flex flex-wrap gap-2.5 sm:gap-3">
              {[
                { Icon: Facebook, label: 'Facebook', url: 'https://www.facebook.com/coachingsinsikar' },
                { Icon: Twitter, label: 'X (Twitter)', url: 'https://x.com/coachingsinsikar' },
                { Icon: Instagram, label: 'Instagram', url: 'https://www.instagram.com/coachingsinsikar' },
                { Icon: Youtube, label: 'YouTube', url: 'https://www.youtube.com/@coachingsinsikar' },
                { Icon: Linkedin, label: 'LinkedIn', url: 'https://www.linkedin.com/company/coachingsinsikar' },
                { Icon: Pinterest, label: 'Pinterest', url: 'https://pin.it/3kdqaG0KN' }
              ].map(({ Icon, label, url }, i) => (
                <a key={i} href={url} target="_blank" rel="noopener noreferrer" aria-label={`Visit our ${label} page`} className="w-10 h-10 rounded-full bg-slate-800 border border-slate-700 flex items-center justify-center text-slate-300 hover:text-white hover:bg-blue-600 hover:border-blue-500 transition-all duration-300 shadow-sm hover:shadow-blue-500/20 hover:-translate-y-1">
                  <Icon className="w-4 h-4" />
                </a>
              ))}
            </div>
          </div>

          {footerSections.map((section) => {
            return (
              <div key={section.title} className="col-span-1 md:col-span-1 lg:col-span-1">
                <h3 className="text-sm font-bold text-white uppercase tracking-wider mb-6 flex items-center gap-2">
                  <span className="w-2 h-2 rounded-full bg-amber-500 inline-block"></span>
                  {section.title}
                </h3>
                <ul className="space-y-4 m-0 p-0" style={{ listStyle: 'none' }}>
                  {section.links.map((link) => {
                    return (
                      <li key={link.label} className="m-0 p-0 flex">
                        <a
                          href={getLinkHref(link.page)}
                          className="text-sm text-slate-100 hover:text-white hover:translate-x-2 transition-all duration-300 text-left bg-transparent border-none p-0 cursor-pointer flex items-center group outline-none focus:outline-none ring-0 no-underline"
                        >
                          <span className="opacity-0 group-hover:opacity-100 text-blue-500 mr-2 transition-opacity">›</span>
                          {link.label}
                        </a>
                      </li>
                    )
                  })}
                </ul>
              </div>
            )
          })}

          <div className="col-span-2 md:col-span-2 lg:col-span-1">
            <h3 className="text-sm font-bold text-white uppercase tracking-wider mb-6 flex items-center gap-2">
               <span className="w-2 h-2 rounded-full bg-blue-500 inline-block"></span>
               Stay Updated
            </h3>
            <div className="space-y-4">
              <p className="text-sm text-slate-200 leading-relaxed m-0">
                Get the latest educational updates and coaching news delivered to your inbox.
              </p>
              <form
                className="relative group m-0 mt-4"
                onSubmit={async (e) => {
                  e.preventDefault();
                  if (!email) return;
                  try {
                    const basePath = (typeof window !== "undefined" && (window as any).BASE_PATH) ? (window as any).BASE_PATH : "";
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content");
                    const res = await fetch(`${basePath}/api/inquiries/collect`, {
                      method: "POST",
                      credentials: "same-origin",
                      headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json",
                        "X-Requested-With": "XMLHttpRequest",
                        ...(csrfToken ? { "X-CSRF-TOKEN": csrfToken } : {}),
                      },
                      body: JSON.stringify({
                        email,
                        source: "footer_newsletter",
                        type: "newsletter"
                      })
                    });
                    if (res.ok) {
                      alert("Successfully joined our newsletter!");
                      setEmail("");
                    } else {
                      const errData = await res.json().catch(() => ({}));
                      alert(errData?.message || "Please enter a valid email address.");
                    }
                  } catch (err) {
                    console.error(err);
                  }
                }}
              >
                <div className="flex items-center bg-slate-800/50 border border-slate-700 rounded-xl p-1.5 focus-within:border-blue-500 focus-within:ring-1 focus-within:ring-blue-500 transition-all">
                  <input
                    type="email"
                    aria-label="Email address for newsletter"
                    placeholder="Enter your email"
                    className="flex-1 min-w-0 bg-transparent border-none outline-none focus:outline-none focus:ring-0 text-sm text-white px-3 py-2 placeholder:text-slate-400 w-full"
                    value={email}
                    onChange={(e) => setEmail(e.target.value)}
                  />
                  <button className="bg-blue-600 text-white px-5 py-2 rounded-full font-semibold text-sm hover:bg-blue-700 transition-colors border-none cursor-pointer shadow-md hover:shadow-blue-600/30 outline-none focus:outline-none ring-0 shrink-0" type="submit">
                    Join
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>

        <div className="pt-8 border-t border-slate-800 flex flex-col md:flex-row justify-between items-center gap-4 pr-14 md:pr-0">
          <p className="text-sm text-slate-200 font-medium m-0">
            © {new Date().getFullYear()} Coaching Sikar. All rights reserved.
          </p>
          <div className="flex items-center gap-6">
            <div className="flex items-center gap-2 text-sm text-slate-100 bg-slate-800 px-3 py-1.5 rounded-full border border-slate-700">
              <div className="w-2 h-2 rounded-full bg-emerald-500 shadow-[0_0_8px_rgba(16,185,129,0.8)] animate-pulse" />
              All Systems Normal
            </div>
          </div>
        </div>
      </div>
    </footer>
  )
}

function InertiaFooterWrapper(props: { global_nav?: any }) {
  let inertiaNav: any = [];
  try {
    const page = usePage();
    if (page?.props?.global_nav) {
      inertiaNav = page.props.global_nav;
    }
  } catch {
    // Graceful fallback outside Inertia context
  }
  const effectiveNav = (props.global_nav !== undefined && props.global_nav !== null) ? props.global_nav : inertiaNav;
  return <FooterCore global_nav={effectiveNav} />;
}

class SafeFooterBoundary extends React.Component<any, { hasError: boolean }> {
  constructor(props: any) {
    super(props);
    this.state = { hasError: false };
  }
  static getDerivedStateFromError() {
    return { hasError: true };
  }
  componentDidCatch() {}
  render() {
    if (this.state.hasError) {
      return <FooterCore global_nav={this.props.fallbackNav} />;
    }
    return this.props.children;
  }
}

export default function BlogFooter(props: { global_nav?: any; isStandalone?: boolean }) {
  const isStandalone = props.isStandalone ||
    (props.global_nav !== undefined && props.global_nav !== null) ||
    (typeof window !== 'undefined' && document.getElementById('home-app') && !document.getElementById('app'));

  if (isStandalone) {
    return <FooterCore global_nav={props.global_nav} />;
  }

  return (
    <SafeFooterBoundary fallbackNav={props.global_nav}>
      <InertiaFooterWrapper global_nav={props.global_nav} />
    </SafeFooterBoundary>
  );
}

