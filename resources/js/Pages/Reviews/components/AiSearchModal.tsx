import React, { useState, useEffect } from 'react';
import { X, Search, Sparkles, Star } from 'lucide-react';
import { Business } from '../types';

interface AiSearchModalProps {
  onClose: () => void;
  onSelectBusiness: (slug: string) => void;
}

export const AiSearchModal: React.FC<AiSearchModalProps> = ({ onClose, onSelectBusiness }) => {
  const [query, setQuery] = useState('');
  const [isSearching, setIsSearching] = useState(false);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);
  const [results, setResults] = useState<{ matches: Business[]; aiRecommendation: string } | null>(null);

  useEffect(() => {
    const handleKeyDown = (e: KeyboardEvent) => {
      if (e.key === 'Escape') {
        onClose();
      }
    };
    window.addEventListener('keydown', handleKeyDown);
    return () => window.removeEventListener('keydown', handleKeyDown);
  }, [onClose]);

  const handleSearchSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!query.trim()) return;

    setIsSearching(true);
    setErrorMsg(null);
    try {
      const res = await fetch('/api/ai/semantic-search', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ query: query.trim() }),
      });
      if (res.status === 401) {
        setErrorMsg('Please log in to use AI semantic search.');
        return;
      }
      const data = await res.json();
      if (!res.ok || !Array.isArray(data?.matches)) {
        setErrorMsg(data?.message || data?.error || 'Could not complete search right now. Please try again.');
        return;
      }
      setResults(data);
    } catch (err) {
      console.error('Semantic search error:', err);
      setErrorMsg('Connection error while running AI search.');
    } finally {
      setIsSearching(false);
    }
  };

  return (
    <div onClick={onClose} className="fixed inset-0 z-50 bg-zinc-900/70 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
      <div onClick={(e) => e.stopPropagation()} className="w-full max-w-2xl bg-zinc-50 dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-md shadow-2xl p-6 sm:p-8 space-y-6 my-8">
        
        {/* Modal Header */}
        <div className="flex items-center justify-between pb-4 border-b border-zinc-200 dark:border-zinc-800">
          <div className="flex items-center gap-2.5">
            <div className="w-9 h-9 rounded-sm bg-blue-100 text-blue-600 flex items-center justify-center">
              <Sparkles className="w-5 h-5" />
            </div>
            <div>
              <h2 className="text-base font-bold text-zinc-900 dark:text-white">Gemini Semantic AI Search</h2>
              <p className="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">Ask in natural language to find verified businesses</p>
            </div>
          </div>

          <button onClick={onClose} className="text-zinc-400 hover:text-zinc-900 dark:hover:text-white transition">
            <X className="w-5 h-5" />
          </button>
        </div>

        {/* Input Form */}
        <form onSubmit={handleSearchSubmit} className="space-y-3">
          <div className="relative">
            <input
              type="text"
              value={query}
              onChange={(e) => setQuery(e.target.value)}
              placeholder="e.g. 'Best IIT-JEE coaching in Sikar with small batch sizes'..."
              className="w-full p-3.5 pl-10 text-xs font-medium rounded-sm bg-zinc-100 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-800 text-zinc-900 dark:text-white focus:outline-none focus:ring-1 focus:ring-blue-600"
            />
            <Search className="w-4 h-4 text-zinc-400 absolute left-3.5 top-4" />
          </div>

          <div className="flex items-center justify-between gap-3 text-xs text-zinc-500 dark:text-zinc-400">
            <span>Try: "NEET coaching on Piprali Road" or "CBSE school with hostel in Sikar"</span>
            <button
              type="submit"
              disabled={!query.trim() || isSearching}
              className="bg-blue-600 hover:bg-blue-700 text-white font-medium px-4 py-2 rounded-md transition-colors text-sm disabled:opacity-50"
            >
              {isSearching ? 'Analyzing...' : 'Ask AI'}
            </button>
          </div>
        </form>

        {errorMsg && (
          <div className="p-3 rounded-sm bg-rose-50 dark:bg-rose-900/20 border border-rose-200 dark:border-rose-800/40 text-xs text-rose-700 dark:text-rose-300 font-medium">
            {errorMsg}
          </div>
        )}

        {/* Search Results Output */}
        {results && (
          <div className="space-y-4 pt-2 border-t border-zinc-200 dark:border-zinc-800">
            <div className="p-4 rounded-xl bg-blue-100 dark:bg-blue-600/20 border border-blue-600/30 text-sm text-blue-700 dark:text-blue-300">
              <span className="font-bold block mb-1.5">AI Recommendation Insight:</span>
              <p className="leading-relaxed text-zinc-900 dark:text-zinc-100">{results.aiRecommendation}</p>
            </div>

            <div className="space-y-3">
              <span className="text-xs font-bold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider block">Matching Verified Businesses</span>
              {results.matches.map((biz) => (
                <div
                  key={biz.id}
                  onClick={() => {
                    onSelectBusiness(biz.slug);
                    onClose();
                  }}
                  className="p-4 rounded-xl bg-zinc-100 dark:bg-zinc-800 hover:bg-blue-100/50 dark:hover:bg-blue-600/10 border border-zinc-200 dark:border-zinc-800 cursor-pointer transition flex items-center justify-between gap-3"
                >
                  <div className="flex items-center gap-3">
                    {biz.logo ? (
                      <img src={biz.logo} alt={biz.name} width="40" height="40" className="w-10 h-10 rounded-lg object-cover border border-zinc-200 dark:border-zinc-800" />
                    ) : (
                      <div className="w-10 h-10 rounded-lg bg-blue-600 text-white font-bold flex items-center justify-center text-sm shrink-0">
                        {(biz.name || 'C').charAt(0).toUpperCase()}
                      </div>
                    )}
                    <div>
                      <h4 className="text-sm font-bold text-zinc-900 dark:text-white">{biz.name}</h4>
                      <p className="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">{biz.categoryName} • {biz.city}</p>
                    </div>
                  </div>

                  <div className="text-right">
                    <div className="text-xs font-extrabold text-blue-600">{biz.trustScore}/100</div>
                    <div className="text-[10px] text-amber-500 font-bold flex items-center gap-0.5 justify-end">
                      <Star className="w-3 h-3 fill-amber-500 text-amber-500" /> {biz.rating}
                    </div>
                  </div>
                </div>
              ))}
            </div>
          </div>
        )}

      </div>
    </div>
  );
};
