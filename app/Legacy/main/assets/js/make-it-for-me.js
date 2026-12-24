/**
 * KF Digitals 2.0 - Make It For Me AI Assistant
 * Intelligent client-side NLP assistant that parses business descriptions
 * and auto-fills template fields with animated feedback.
 * 100% client-side — no API calls, no external dependencies.
 */

(function() {
    'use strict';

    // ============================================
    // FIELD MAPPING CONFIGURATION
    // ============================================

    const FIELD_MAP = {
        // Meta & Branding
        'meta.business_name': { label: 'Business Name', type: 'text' },
        'meta.page_title': { label: 'Page Title', type: 'text' },
        'meta.tagline': { label: 'Tagline', type: 'text' },
        'branding.primary_color': { label: 'Primary Color', type: 'color' },
        'branding.secondary_color': { label: 'Secondary Color', type: 'color' },
        'branding.accent_color': { label: 'Accent Color', type: 'color' },
        'branding.show_logo': { label: 'Show Logo', type: 'boolean' },
        // Hero Section
        'hero.tagline': { label: 'Hero Tagline', type: 'text' },
        'hero.headline': { label: 'Main Headline', type: 'text' },
        'hero.subheadline': { label: 'Subheadline', type: 'textarea' },
        'hero.email': { label: 'Email', type: 'email' },
        'hero.cta_primary_text': { label: 'Primary CTA Text', type: 'text' },
        'hero.cta_primary_link': { label: 'Primary CTA Link', type: 'url' },
        'hero.cta_secondary_text': { label: 'Secondary CTA Text', type: 'text' },
        // About Section
        'about.name': { label: 'Professional Name', type: 'text' },
        'about.title': { label: 'Professional Title', type: 'text' },
        'about.bio': { label: 'Bio/Description', type: 'textarea' },
        'about.bio_full': { label: 'Full Bio', type: 'textarea' },
        // Contact Section
        'contact.phone': { label: 'Phone Number', type: 'tel' },
        'contact.email': { label: 'Contact Email', type: 'email' },
        'contact.address.line1': { label: 'Address Line 1', type: 'text' },
        'contact.address.line2': { label: 'City, State ZIP', type: 'text' },
        'contact.hours': { label: 'Business Hours', type: 'text' },
        'contact.heading': { label: 'Contact Heading', type: 'text' },
        'contact.subheading': { label: 'Contact Subheading', type: 'text' },
        // Hero Section (extra)
        'hero.section_title': { label: 'Hero Section Title', type: 'text' },
        'hero.section_description': { label: 'Hero Section Description', type: 'textarea' },
        // Services Section
        'services.section_title': { label: 'Services Title', type: 'text' },
        'services.section_description': { label: 'Services Description', type: 'textarea' },
        // Stats
        'stats.years_experience': { label: 'Years Experience', type: 'number' },
        'stats.cases_won': { label: 'Cases/Clients Served', type: 'number' },
        'stats.success_rate': { label: 'Success Rate %', type: 'number' },
        // Branding extras
        'branding.nav_icon': { label: 'Nav Icon', type: 'text' },
        // Testimonials
        'testimonials.section_title': { label: 'Testimonials Title', type: 'text' },
        'footer.message': { label: 'Footer Message', type: 'text' }
    };

    // ============================================
    // COLOR SCHEMES BY INDUSTRY
    // ============================================

    const COLOR_SCHEMES = {
        lawyers: {
            primary: '#1e3a8a',
            secondary: '#3730a3',
            accent: '#b8860b',
            // Added real estate law terms and bankruptcy terms to lawyers keywords
            keywords: ['law', 'legal', 'attorney', 'lawyer', 'firm', 'court', 'justice', 'closing', 'closings', 'title search', 'settlement', 'refinance', 'hud-1', 'lender', 'title order', 'real estate law', 'real estate attorney', 'bankruptcy', 'chapter 7', 'chapter 13', 'debt', 'creditor', 'debtor', 'personal injury', 'workers compensation', 'consumer protection', 'bar', 'contracts', 'mergers', 'acquisitions', 'litigation', 'counsel', 'business formation', 'employment law', 'law group', 'law firm', 'law office']
        },
        'criminal-defense': {
            primary: '#1a1a1a',
            secondary: '#333333',
            accent: '#ffffff',
            keywords: ['criminal', 'defense', 'felony', 'dui', 'prosecutor']
        },
        'entertainment-law': {
            primary: '#1e3a8a',
            secondary: '#581c87',
            accent: '#daa520',
            keywords: ['entertainment', 'music', 'artist', 'producer', 'trademark', 'copyright']
        },
        beauty: {
            primary: '#be185d',
            secondary: '#db2777',
            accent: '#f9a8d4',
            keywords: ['beauty', 'salon', 'spa', 'hair', 'nails', 'makeup', 'wellness']
        },
        hvac: {
            primary: '#0369a1',
            secondary: '#0284c7',
            accent: '#f97316',
            keywords: ['hvac', 'heating', 'cooling', 'air', 'plumbing', 'repair', 'service']
        },
        healthcare: {
            primary: '#059669',
            secondary: '#10b981',
            accent: '#34d399',
            keywords: ['health', 'medical', 'doctor', 'clinic', 'care', 'patient', 'therapy']
        },
        'real-estate': {
            primary: '#7c3aed',
            secondary: '#8b5cf6',
            accent: '#c4b5fd',
            keywords: ['real estate', 'property', 'home', 'house', 'agent', 'broker', 'realty']
        },
        restaurant: {
            primary: '#dc2626',
            secondary: '#ef4444',
            accent: '#fbbf24',
            keywords: ['restaurant', 'food', 'dining', 'cafe', 'cuisine', 'chef', 'menu', 'kitchen', 'cook', 'cooking', 'catering', 'eatery', 'diner', 'brunch', 'takeout', 'delivery', 'plates', 'dishes', 'table', 'shrimp', 'grill', 'bbq', 'bistro', 'bar and grill', 'soul food', 'southern', 'wings', 'tacos', 'pizza', 'bakery', 'portions', 'grits']
        }
    };

    // ============================================
    // INDUSTRY PRESETS
    // ============================================

    const INDUSTRY_PRESETS = {
        lawyers: {
            services: [
                { icon: 'fas fa-gavel', title: 'Criminal Defense', description: 'Aggressive defense representation for criminal charges.', features: ['Case evaluation', 'Court representation', 'Plea negotiation'] },
                { icon: 'fas fa-home', title: 'Real Estate Law', description: 'Complete real estate legal services.', features: ['Property transfers', 'Title searches', 'Closing services'] },
                { icon: 'fas fa-briefcase', title: 'Business Law', description: 'Comprehensive business legal services.', features: ['Contract drafting', 'Business formation', 'Compliance'] }
            ],
            credentials: [
                { icon: 'fas fa-certificate', text: 'Bar Certified Attorney' },
                { icon: 'fas fa-clock', text: '20+ Years Experience' },
                { icon: 'fas fa-trophy', text: 'Award-Winning Practice' }
            ],
            headline: 'Expert Legal Representation You Can Trust',
            subheadline: 'Delivering exceptional legal services with integrity, expertise, and personalized attention to every client'
        },
        'criminal-defense': {
            services: [
                { icon: 'fas fa-gavel', title: 'Criminal Justice', description: 'Aggressive defense for felony and misdemeanor charges.', features: ['Felony defense', 'Misdemeanor cases', 'Case dismissals'] },
                { icon: 'fas fa-car', title: 'DUI Defense', description: 'Experienced DUI defense to protect your license.', features: ['License protection', 'Court hearings', 'Charge reduction'] },
                { icon: 'fas fa-child', title: 'Juvenile Defense', description: 'Protecting young people\'s futures.', features: ['Juvenile court', 'Record sealing', 'Family advocacy'] },
                { icon: 'fas fa-balance-scale', title: 'Civil Litigation', description: 'Strategic civil litigation representation.', features: ['Dispute resolution', 'Trial advocacy', 'Settlements'] }
            ],
            credentials: [
                { icon: 'fas fa-certificate', text: 'Bar Admitted' },
                { icon: 'fas fa-clock', text: '10+ Years Experience' },
                { icon: 'fas fa-gavel', text: 'Former Prosecutor' }
            ],
            headline: 'Aggressive Criminal Defense When You Need It Most',
            subheadline: 'Former prosecutor with extensive criminal litigation experience defending clients charged with serious crimes'
        },
        'entertainment-law': {
            services: [
                { icon: 'fas fa-trademark', title: 'Trademark Application', description: 'Protect your brand and intellectual property.', features: ['Brand protection', 'IP registration', 'Enforcement'] },
                { icon: 'fas fa-file-contract', title: 'Contracts & Agreements', description: 'Recording contracts, licensing deals, and negotiations.', features: ['Contract review', 'License deals', 'Negotiations'] },
                { icon: 'fas fa-building', title: 'Corporate & Incorporation', description: 'Business formation for entertainment ventures.', features: ['LLC formation', 'Corporate structure', 'Compliance'] },
                { icon: 'fas fa-music', title: 'Entertainment Law', description: 'Copyright infringement and royalty disputes.', features: ['Copyright claims', 'Royalty disputes', 'Artist rights'] }
            ],
            credentials: [
                { icon: 'fas fa-certificate', text: 'Bar Certified' },
                { icon: 'fas fa-clock', text: '30+ Years Experience' },
                { icon: 'fas fa-trophy', text: 'Legal Elite Recognition' }
            ],
            headline: 'Entertainment Law Excellence',
            subheadline: 'Protecting artists, producers, and entertainment businesses with decades of legal expertise'
        },
        beauty: {
            services: [
                { icon: 'fas fa-cut', title: 'Hair Services', description: 'Professional cuts, color, and styling.', features: ['Custom styling', 'Color consultation', 'Damage repair'] },
                { icon: 'fas fa-spa', title: 'Spa Treatments', description: 'Relaxing facials and body treatments.', features: ['Deep relaxation', 'Skin care', 'Aromatherapy'] },
                { icon: 'fas fa-hand-sparkles', title: 'Nail Services', description: 'Manicures, pedicures, and nail art.', features: ['Gel polish', 'Nail art', 'Full sets'] }
            ],
            credentials: [
                { icon: 'fas fa-certificate', text: 'Licensed Professionals' },
                { icon: 'fas fa-star', text: '5-Star Rated' },
                { icon: 'fas fa-heart', text: 'Client Focused' }
            ],
            headline: 'Your Beauty, Our Passion',
            subheadline: 'Experience luxury beauty services in a relaxing, welcoming environment'
        },
        hvac: {
            services: [
                { icon: 'fas fa-snowflake', title: 'AC Repair', description: 'Fast, reliable air conditioning repair.', features: ['Same-day service', 'All brands', 'Warranty included'] },
                { icon: 'fas fa-fire', title: 'Heating Services', description: 'Keep your home warm all winter.', features: ['Furnace repair', 'Heat pump service', 'Emergency calls'] },
                { icon: 'fas fa-tools', title: 'Maintenance', description: 'Preventive maintenance plans.', features: ['Scheduled service', 'Inspections', 'Preventive care'] }
            ],
            credentials: [
                { icon: 'fas fa-certificate', text: 'Licensed & Insured' },
                { icon: 'fas fa-clock', text: '24/7 Emergency Service' },
                { icon: 'fas fa-thumbs-up', text: 'Satisfaction Guaranteed' }
            ],
            headline: 'Your Comfort Is Our Priority',
            subheadline: 'Professional HVAC services for residential and commercial properties'
        },
        healthcare: {
            services: [
                { icon: 'fas fa-running', title: 'Physical Therapy', description: 'Personalized rehabilitation programs for optimal recovery.', features: ['Custom rehab plans', 'Pain management', 'Mobility training'] },
                { icon: 'fas fa-heartbeat', title: 'Wellness Programs', description: 'Comprehensive wellness and preventive care plans.', features: ['Health screening', 'Nutrition guidance', 'Lifestyle coaching'] },
                { icon: 'fas fa-user-md', title: 'Specialist Consultations', description: 'Expert evaluations and treatment planning.', features: ['Expert evaluation', 'Treatment plans', 'Follow-up care'] }
            ],
            credentials: [
                { icon: 'fas fa-user-md', text: 'Board Certified' },
                { icon: 'fas fa-clock', text: '10+ Years Experience' },
                { icon: 'fas fa-heart', text: 'Patient-Centered Care' }
            ],
            headline: 'Your Health, Our Priority',
            subheadline: 'Compassionate, expert care tailored to your recovery and wellness goals'
        },
        restaurant: {
            services: [
                { icon: 'fas fa-utensils', title: 'Dine-In', description: 'Enjoy a warm, welcoming dining experience.', features: ['Full menu', 'Family friendly', 'Cozy atmosphere'] },
                { icon: 'fas fa-concierge-bell', title: 'Catering', description: 'Full-service catering for events of any size.', features: ['Custom menus', 'Event planning', 'Setup & service'] },
                { icon: 'fas fa-motorcycle', title: 'Takeout & Delivery', description: 'Fresh food delivered right to your door.', features: ['Online ordering', 'Fast delivery', 'Curbside pickup'] }
            ],
            credentials: [
                { icon: 'fas fa-star', text: 'Top Rated' },
                { icon: 'fas fa-award', text: 'Community Favorite' },
                { icon: 'fas fa-heart', text: 'Made with Love' }
            ],
            headline: 'A Culinary Experience Like No Other',
            subheadline: 'Soulful food, generous portions, and unforgettable flavors'
        },
        'real-estate': {
            services: [
                { icon: 'fas fa-home', title: 'Residential Sales', description: 'Expert guidance buying and selling homes.', features: ['Buyer representation', 'Home staging', 'Negotiation'] },
                { icon: 'fas fa-building', title: 'Commercial Properties', description: 'Investment and commercial real estate services.', features: ['Investment analysis', 'Lease negotiation', 'Property management'] },
                { icon: 'fas fa-search', title: 'Market Analysis', description: 'Comprehensive market insights and valuations.', features: ['Comparative analysis', 'Pricing strategy', 'Market trends'] }
            ],
            credentials: [
                { icon: 'fas fa-certificate', text: 'Licensed Realtor' },
                { icon: 'fas fa-clock', text: '10+ Years Experience' },
                { icon: 'fas fa-trophy', text: 'Top Producer' }
            ],
            headline: 'Your Dream Home Awaits',
            subheadline: 'Trusted real estate expertise for buyers, sellers, and investors'
        }
    };

    // ============================================
    // SMART FOLLOW-UP QUESTION VARIANTS
    // ============================================

    const QUESTION_VARIANTS = {
        'meta.business_name': [
            "What's the name of your business?",
            "Could you tell me your business or company name?",
            "What should we call your business on the website?"
        ],
        'contact.phone': [
            "What's the best phone number to reach you at?",
            "Got a phone number you'd like displayed on the site?",
            "What phone number should clients use to contact you?"
        ],
        'contact.address.line2': [
            "Where is your business located? (City, State)",
            "What city and state do you serve?",
            "Where are you based?"
        ],
        'about.title': [
            "What's your professional title? (e.g., Attorney, Owner, Stylist)",
            "How would you describe your role — what title should we use?",
            "What title best describes what you do?"
        ],
        'contact.hours': [
            "What are your business hours?",
            "When are you typically open for business?",
            "What hours should we display on your site?"
        ],
        'hero.tagline': [
            "Do you have a tagline or slogan you'd like to use?",
            "Any catchy phrase that represents your business?",
            "Got a motto or tagline for the hero section?"
        ],
        'about.bio': [
            "Tell me a bit about yourself — background, experience, what makes you stand out.",
            "Can you share a short bio or description for the About section?",
            "What should visitors know about you and your expertise?"
        ]
    };

    const QUESTION_PRIORITY = [
        'meta.business_name', 'contact.phone', 'contact.address.line2',
        'about.title', 'contact.hours', 'hero.tagline', 'about.bio'
    ];

    // ============================================
    // FAQ MAP — Canned answers for common questions
    // ============================================

    const FAQ_MAP = {
        'change color': "You can pick a color scheme preset from the Design Presets section below the form, or manually set primary/secondary colors. Just tell me a color you like and I'll apply it!",
        'add service': "Just tell me your services and I'll add them. For example: 'We offer haircuts, coloring, and nail services.'",
        'add more service': "Tell me the additional services you'd like to include and I'll add them to the list.",
        'change font': "Font settings are managed in the Design section of the template editor. I can help you fill in the content fields though!",
        'add image': "Images can be uploaded directly in the template editor. I focus on filling in text content and colors.",
        'start over': "Sure! I'll clear everything and we can start fresh. Just describe your business again.",
        'what can you do': "I can auto-fill your website template! Tell me about your business — name, location, services, phone, hours — and I'll populate the form fields for you.",
        'help': "Just type naturally about your business. For example: 'I'm a criminal defense attorney in Atlanta, GA with 15 years of experience. My phone is 404-555-1234.' I'll extract details and fill in the form.",
        'how does this work': "Describe your business in your own words — paste a bio, list your services, dump your LinkedIn About section — and I'll pull out the key details and auto-fill the website template for you.",
        'preview': "You can preview your template by clicking the 'View Live' or 'Preview' button in the editor. I'll keep filling in fields as you give me more info!"
    };

    // ============================================
    // ACK PHRASES — Rotated for variety
    // ============================================

    const ACK_PHRASES = [
        "I've set", "Updated", "Got it —", "Added:", "Done —", "Noted —", "Set"
    ];

    // ============================================
    // INTENT ENGINE
    // ============================================

    class IntentEngine {
        static tokenize(text) {
            return text.toLowerCase().replace(/[^\w\s'-]/g, ' ').split(/\s+/).filter(Boolean);
        }

        static classifyIntent(text, tokens) {
            const lower = text.toLowerCase().trim();
            const wordCount = tokens.length;

            // GREETING
            if (wordCount <= 4 && /^(hi|hello|hey|howdy|greetings|sup|yo)\b/.test(lower)) return 'GREETING';

            // QUESTION
            if (lower.endsWith('?')) return 'QUESTION';

            // CORRECT_FIELD
            const correctionStarts = ['no,', 'no ', 'actually', 'wait', 'wrong', 'change', 'update', 'fix', "it's", 'its', 'the name is', 'my name is', 'not ', 'incorrect'];
            if (correctionStarts.some(s => lower.startsWith(s))) return 'CORRECT_FIELD';

            // ADD_SERVICE
            if (/\b(we also|i also|also offer|also do|i offer|we offer|our services|services include|we provide|i provide)\b/.test(lower)) return 'ADD_SERVICE';

            // DUMP
            if (wordCount >= 100) return 'DUMP';

            // PROVIDE_INFO
            return 'PROVIDE_INFO';
        }

        // Post-extraction validation: reject garbage business names
        static isCleanBusinessName(name) {
            if (!name || typeof name !== 'string') return false;
            const t = name.trim();
            if (t.length < 2 || t.split(/\s+/).length > 10) return false;
            // Must start with a capital letter (after trimming)
            if (!/^[A-Z]/.test(t)) return false;
            // Reject if contains common verbs that indicate sentence fragments
            const verbPattern = /\b(is|was|are|were|has|have|had|been|do|does|did|got|grew|went|came|run|ran|focus|said|asked|started|opened|moved|worked|left|made|always|never|usually|honestly|anyway|basically|actually|just|really|also|the|a|an|my|our|his|her|its|their|so|but|or|if|when|because|after|before|since|until|while)\b/i;
            if (verbPattern.test(t)) return false;
            // Reject if contains commas mid-name (sentence bleed)
            if (/,/.test(t.replace(/,\s*(LLC|Inc|Corp|Co|LLP|PLLC|P\.?C\.?|P\.?A\.?)\.?$/i, ''))) return false;
            // Reject if every content word is a practice area term (e.g. "Worker's Compensation", "Personal Injury")
            const PRACTICE_AREA_TERMS = new Set([
                'bankruptcy', 'compensation', 'injury', 'defense', 'protection', 'litigation',
                'divorce', 'custody', 'adoption', 'immigration', 'deportation', 'negligence',
                'malpractice', 'foreclosure', 'eviction', 'probate', 'guardianship', 'dui', 'dwi',
                'criminal', 'civil', 'personal', 'worker', 'workers', 'consumer', 'employment',
                'estate', 'planning', 'relief', 'debt', 'settlement', 'recovery', 'representation'
            ]);
            const words = t.toLowerCase().replace(/['']/g, ' ').split(/\s+/);
            const contentWords = words.filter(w => w.length > 2 && !['and', 'the', 'of', 'for', '&'].includes(w));
            if (contentWords.length > 0 && contentWords.every(w => PRACTICE_AREA_TERMS.has(w))) return false;
            return true;
        }

        static toTitleCase(str) {
            return str.replace(/\b\w+/g, w => {
                const skip = ['and', 'or', 'the', 'of', 'in', 'at', 'to', 'for', 'a', 'an'];
                return skip.includes(w.toLowerCase()) ? w.toLowerCase() : w.charAt(0).toUpperCase() + w.slice(1).toLowerCase();
            });
        }

        static extractBusinessName(tokens, rawText) {
            const lower = rawText.toLowerCase();
            const candidates = [];

            // Strategy 1: "Name + LLC/Inc" (most reliable)
            const llcPattern = /([A-Z][a-zA-Z&'.\-]+(?:\s+[A-Z&][a-zA-Z&'.\-]+){0,4})(?:,?\s*)(LLC|L\.?L\.?C\.?|Inc\.?|Corp\.?|Corporation|P\.?C\.?|P\.?A\.?|LLP|PLLC)\b/g;
            let llcMatch;
            while ((llcMatch = llcPattern.exec(rawText)) !== null) {
                const fullName = (llcMatch[1].trim() + ', ' + llcMatch[2]).replace(/,\s*,/g, ',');
                if (fullName.split(/\s+/).length <= 7 && IntentEngine.isCleanBusinessName(llcMatch[1].trim())) {
                    candidates.push({ name: fullName, score: 100, index: llcMatch.index });
                }
            }

            // Strategy 2: "X Law Firm / X Law Group"
            const lawPattern = /([A-Z][a-zA-Z&'.\-]+(?:\s+[A-Z&][a-zA-Z&'.\-]+){0,3})\s+(Law(?:\s+(?:Firm|Group|Office|Practice|Associates))?)\b/g;
            const skipLawPrefixes = ['bankruptcy', 'real estate', 'criminal', 'family', 'corporate', 'business', 'employment', 'immigration', 'tax', 'estate', 'personal injury', 'the', 'our', 'your', 'this', 'that'];
            let lawMatch;
            while ((lawMatch = lawPattern.exec(rawText)) !== null) {
                const prefix = lawMatch[1].trim().toLowerCase();
                // Only skip if the entire prefix IS a generic practice area term (e.g. "Family" alone)
                // Don't skip multi-word proper names like "Meridian Family" or "Tran Business"
                const prefixWords = lawMatch[1].trim().split(/\s+/);
                const isGenericPrefix = skipLawPrefixes.includes(prefix) || (prefixWords.length <= 1 && skipLawPrefixes.some(s => prefix === s));
                if (isGenericPrefix) continue;
                const fullName = lawMatch[1].trim() + ' ' + lawMatch[2].trim();
                if (fullName.split(/\s+/).length <= 5 && IntentEngine.isCleanBusinessName(fullName)) {
                    candidates.push({ name: fullName, score: 90, index: lawMatch.index });
                }
            }

            // Strategy 3: Possessive name — "Darnell's Southern Table", "Cole's Beauty Studio", "Amani's barbershop"
            const possessivePattern = /([A-Z][a-z]+(?:[\u2019']s|s[\u2019']))\s+([A-Za-z][a-zA-Z]+(?:\s+[A-Za-z][a-zA-Z]+){0,3})/g;
            const POSSESSIVE_BLOCKLIST = new Set([
                'compensation', 'injury', 'defense', 'protection', 'relief', 'assistance',
                'recovery', 'settlement', 'representation', 'counsel', 'advocacy',
                'services', 'solutions', 'experience', 'knowledge', 'expertise',
                'complaint', 'liability', 'negligence', 'damages', 'claims',
                'treatment', 'therapy', 'care', 'wellness', 'health',
                'satisfaction', 'guarantee', 'commitment', 'dedication',
                'passion', 'mission', 'vision', 'goal', 'approach', 'process'
            ]);
            let possMatch;
            while ((possMatch = possessivePattern.exec(rawText)) !== null) {
                const fullName = possMatch[0].trim();
                // Check that the first word of the second part is not a legal/service term
                const secondPartFirstWord = possMatch[2].trim().split(/\s+/)[0].toLowerCase();
                if (POSSESSIVE_BLOCKLIST.has(secondPartFirstWord)) continue;
                if (fullName.split(/\s+/).length <= 5) {
                    candidates.push({ name: fullName, score: 85, index: possMatch.index });
                }
            }

            // Strategy 4: Business suffix — "X Studio/Salon/Clinic/Services/Group/Associates"
            const suffixPattern = /([A-Z][a-zA-Z&'.\-]+(?:\s+[A-Z&][a-zA-Z&'.\-]+){0,3})\s+(Group|Associates|Partners|Firm|Services|Solutions|Agency|Studio|Salon|Spa|Clinic|Practice|Enterprises|Consulting|Realty|Properties|Rehabilitation|Wellness|Table)\b/g;
            const skipPrefixes = ['missouri', 'illinois', 'north', 'south', 'east', 'west', 'metro', 'metropolitan', 'the', 'our', 'your', 'their', 'this', 'that', 'physical', 'american', 'welcome', 'founded', 'every', 'here'];
            let suffixMatch;
            while ((suffixMatch = suffixPattern.exec(rawText)) !== null) {
                const prefix = suffixMatch[1].trim().toLowerCase();
                if (skipPrefixes.some(s => prefix === s || prefix.startsWith(s + ' '))) continue;
                // Ensure suffix is a standalone word (not part of a longer word like "counties")
                const afterSuffix = rawText.substring(suffixMatch.index + suffixMatch[0].length);
                if (/^[a-zA-Z]/.test(afterSuffix)) continue;
                // Require at least one proper noun word (capital, 3+ chars) in prefix
                const prefixWords = suffixMatch[1].trim().split(/\s+/);
                const hasProperNoun = prefixWords.some(w => /^[A-Z][a-z]{2,}/.test(w));
                if (!hasProperNoun) continue;
                const fullName = suffixMatch[1].trim() + ' ' + suffixMatch[2].trim();
                if (fullName.split(/\s+/).length <= 5 && IntentEngine.isCleanBusinessName(fullName)) {
                    candidates.push({ name: fullName, score: 80, index: suffixMatch.index });
                }
            }

            // Strategy 5: "Her clinic, X" / "opened X" / "founded X" / "called X"
            const contextTriggers = [
                /(?:clinic|salon|studio|restaurant|shop|store|office|firm|business|company)[,]?\s+([A-Z][a-zA-Z&'.\-]+(?:\s+[A-Z&][a-zA-Z&'.\-]+){0,4})/g,
                /(?:called|named|founded|opened|started|launched|created)\s+([A-Z][a-zA-Z&'.\s\-]+?)(?:\s+(?:in|on|at|back|after|where|which|that|and|,|\.))/g
            ];
            for (const pattern of contextTriggers) {
                let ctxMatch;
                while ((ctxMatch = pattern.exec(rawText)) !== null) {
                    const name = ctxMatch[1].trim().replace(/[.,]+$/, '');
                    if (name.split(/\s+/).length <= 5 && IntentEngine.isCleanBusinessName(name)) {
                        candidates.push({ name, score: 75, index: ctxMatch.index });
                    }
                }
            }

            // Strategy 6: Lowercase trigger phrases — "i own cole beauty studio", "my business is X", "called gloss beauty bar"
            const lowerTriggers = [
                { re: /(?:i\s+own|i\s+run|i\s+started|i\s+founded|i\s+opened)\s+([a-z][a-z&'.\s\-]{2,50}?)(?:\s+(?:its|it'?s|in|on|at|we|and|the|,|\.|$))/gi, score: 70 },
                { re: /(?:my\s+(?:business|company|salon|studio|firm|clinic|shop|restaurant)\s+is|my\s+(?:business|company|salon|studio|firm|clinic|shop|restaurant)\s+called)\s+([a-z][a-z&'.\s\-]{2,50}?)(?:\s+(?:its|it'?s|in|on|at|we|and|the|,|\.|$))/gi, score: 70 },
                { re: /(?:called|named)\s+([a-z][a-z&'.\s\-]{2,50}?)(?:\s+(?:its|it'?s|in|on|at|we|and|the|,|\.|$))/gi, score: 68 }
            ];
            for (const { re, score } of lowerTriggers) {
                let ltMatch;
                while ((ltMatch = re.exec(rawText)) !== null) {
                    const name = IntentEngine.toTitleCase(ltMatch[1].trim().replace(/[.,]+$/, ''));
                    if (name.split(/\s+/).length <= 6 && name.length > 3) {
                        candidates.push({ name, score, index: ltMatch.index });
                    }
                }
            }

            // Strategy 7: Capitalized trigger phrases — "I'm [Name]", "We are [Name]"
            const capTriggers = ["i'm ", "im ", "i am ", "we are ", "we're ", "my business is ", "my company is ", "called ", "named "];
            for (const trigger of capTriggers) {
                const idx = lower.indexOf(trigger);
                if (idx === -1) continue;
                const after = rawText.substring(idx + trigger.length).trim();
                const m = after.match(/^([A-Z][a-zA-Z&'.\-]+(?:\s+[A-Z][a-zA-Z&'.\-]+){0,4})/);
                if (m) {
                    const name = m[1].trim().replace(/[.,]+$/, '');
                    if (IntentEngine.isCleanBusinessName(name)) {
                        candidates.push({ name, score: 65, index: idx });
                    }
                }
            }

            // Strategy 8: Quoted business name
            const quoted = rawText.match(/["']([A-Z][^"']{2,50})["']/);
            if (quoted) {
                const q = quoted[1].trim();
                const genericTerms = ['good faith', 'estimate', 'settlement', 'closing', 'contract', 'order'];
                const isGeneric = genericTerms.some(t => q.toLowerCase().includes(t));
                if (!isGeneric && q.split(/\s+/).length <= 6) {
                    candidates.push({ name: q, score: 60, index: quoted.index });
                }
            }

            // Strategy 9: Correction phrases — "change the name is X", "the name is X", "my name is X"
            const correctionPattern = /(?:change|set|update|the|my)\s+(?:the\s+)?(?:business\s+)?name\s+(?:is|to|=|:)\s+["']?([A-Za-z][A-Za-z'\s\-]{2,50}?)(?:["'\.,]|$)/i;
            const corrMatch = correctionPattern.exec(rawText);
            if (corrMatch) {
                const name = IntentEngine.toTitleCase(corrMatch[1].trim().replace(/[.,]+$/, ''));
                if (name.split(/\s+/).length <= 6 && name.length > 2 && IntentEngine.isCleanBusinessName(name)) {
                    candidates.push({ name, score: 95, index: corrMatch.index });
                }
            }

            // Strategy 10: Email domain fallback
            const emailMatch = rawText.match(/[a-zA-Z0-9._%+-]+@([a-zA-Z0-9-]+)\.(com|net|org|law|legal|attorney)/i);
            if (emailMatch) {
                const domain = emailMatch[1].toLowerCase();
                if (/law|legal|attorney|hvac|beauty|salon|rehab/.test(domain)) {
                    let parsed = domain
                        .replace(/lawfirm$/i, ' Law Firm').replace(/lawgroup$/i, ' Law Group')
                        .replace(/lawoffice$/i, ' Law Office').replace(/legal$/i, ' Legal')
                        .replace(/law$/i, ' Law').replace(/hvac$/i, ' HVAC')
                        .replace(/salon$/i, ' Salon').replace(/rehab$/i, ' Rehab');
                    parsed = parsed.charAt(0).toUpperCase() + parsed.slice(1);
                    parsed = parsed.replace(/\s+/g, ' ').trim();
                    if (parsed.length >= 4) {
                        candidates.push({ name: parsed, score: 30, index: emailMatch.index });
                    }
                }
            }

            // Pick the best candidate: highest score wins, ties broken by earliest position
            if (candidates.length === 0) return null;
            candidates.sort((a, b) => b.score - a.score || a.index - b.index);
            return candidates[0].name;
        }

        static extractPhone(rawText) {
            // Match various phone formats: (404) 829-2990, 404.829.2990, 404-829-2990, etc.
            // Also handle "p 404.829.2990" prefix format
            const m = rawText.match(/(?:p\s+)?\+?1?[-.\s]?\(?\d{3}\)?[-.\s]?\d{3}[-.\s]?\d{4}/);
            if (!m) return null;
            const digits = m[0].replace(/\D/g, '');
            const d = digits.length === 11 ? digits.slice(1) : digits;
            if (d.length !== 10) return null;
            // Return in format matching the input style or standard format
            return `${d.slice(0,3)}.${d.slice(3,6)}.${d.slice(6)}`;
        }

        static extractEmail(rawText) {
            const m = rawText.match(/([a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,})/i);
            return m ? m[1] : null;
        }

        static extractLocation(tokens, rawText) {
            // Multi-office detector: if text describes multiple offices/locations, don't guess a single city
            const multiOfficeSignals = [
                /\b(four|five|six|seven|eight|nine|ten|\d+)\s+offices?\b/i,
                /offices?\s+(?:located\s+)?(?:in|on|throughout)\s+.{3,30}\s+and\b/i,
                /(?:missouri|illinois|georgia|florida|texas|california)\s+(?:side|office|location)/i,
                /multiple\s+(?:offices?|locations?)/i,
                /\b(?:we\s+(?:have|operate|maintain)\s+(?:four|five|six|\d+)\s+offices?)\b/i
            ];
            if (multiOfficeSignals.some(p => p.test(rawText))) {
                return null; // Multi-location firm — don't guess a single city
            }

            // Invalid city words that should never be captured as a city name
            const INVALID_CITY_WORDS = new Set([
                'the', 'our', 'your', 'their', 'most', 'some', 'many', 'both',
                'each', 'other', 'another', 'which', 'where', 'when', 'what',
                'this', 'that', 'these', 'those', 'here', 'there', 'then',
                'click', 'side', 'area', 'county', 'client', 'office', 'case'
            ]);

            const compassDirs = /^(N|S|E|W|NE|NW|SE|SW|North|South|East|West|Northeast|Northwest|Southeast|Southwest)$/i;
            const stateNames = 'Alabama|Alaska|Arizona|Arkansas|California|Colorado|Connecticut|Delaware|Florida|Georgia|Hawaii|Idaho|Illinois|Indiana|Iowa|Kansas|Kentucky|Louisiana|Maine|Maryland|Massachusetts|Michigan|Minnesota|Mississippi|Missouri|Montana|Nebraska|Nevada|New Hampshire|New Jersey|New Mexico|New York|North Carolina|North Dakota|Ohio|Oklahoma|Oregon|Pennsylvania|Rhode Island|South Carolina|South Dakota|Tennessee|Texas|Utah|Vermont|Virginia|Washington|West Virginia|Wisconsin|Wyoming';
            const stateAbbrs = 'AL|AK|AZ|AR|CA|CO|CT|DC|DE|FL|GA|HI|ID|IL|IN|IA|KS|KY|LA|ME|MD|MA|MI|MN|MS|MO|MT|NE|NV|NH|NJ|NM|NY|NC|ND|OH|OK|OR|PA|RI|SC|SD|TN|TX|UT|VT|VA|WA|WV|WI|WY';
            const allStates = stateNames + '|' + stateAbbrs;

            // 1. ZIP-anchored: "City, State ZIP" or "City State ZIP" (case-insensitive city)
            const zipAnchored = rawText.match(new RegExp('([A-Za-z][a-zA-Z\\s]{1,25}),?\\s*(' + allStates + ')\\s+(\\d{5})', 'i'));
            if (zipAnchored) {
                let city = zipAnchored[1].trim().replace(/^[^A-Za-z]+/, '');
                // Strip leading prepositions that got captured (e.g. "in murfreesboro")
                city = city.replace(/^(?:in|at|from|near|of)\s+/i, '');
                city = IntentEngine.toTitleCase(city);
                let state = zipAnchored[2].trim();
                // Title-case full state names, uppercase abbreviations
                state = state.length === 2 ? state.toUpperCase() : IntentEngine.toTitleCase(state);
                const zip = zipAnchored[3];
                if (!compassDirs.test(city) && city.length >= 2) {
                    return `${city}, ${state} ${zip}`;
                }
            }

            // 2. City, State without ZIP (capital city required)
            const cityState = rawText.match(new RegExp('([A-Z][a-zA-Z]{2,20}(?:\\s[A-Z][a-zA-Z]+)?),\\s*(' + allStates + ')\\b', ''));
            if (cityState) {
                const city = cityState[1].trim();
                // Validate city is not an invalid word
                if (!compassDirs.test(city) && !INVALID_CITY_WORDS.has(city.toLowerCase())) {
                    return city + ', ' + cityState[2].trim();
                }
            }

            // 3. Case-insensitive "city state" without comma (e.g. "memphis tn 38112", "nashville tennessee")
            const looseMatch = rawText.match(new RegExp('\\b([a-zA-Z]{3,20})\\s+(' + allStates + ')(?:\\s+(\\d{5}))?\\b', 'i'));
            if (looseMatch) {
                let city = IntentEngine.toTitleCase(looseMatch[1].trim());
                const state = looseMatch[2].trim().length === 2 ? looseMatch[2].trim().toUpperCase() : IntentEngine.toTitleCase(looseMatch[2].trim());
                const zip = looseMatch[3] || '';
                // Validate city is not an invalid word
                if (!compassDirs.test(city) && city.length >= 3 && !INVALID_CITY_WORDS.has(city.toLowerCase())) {
                    return `${city}, ${state}${zip ? ' ' + zip : ''}`;
                }
            }

            // 4. Trigger-phrase approach — clean output, trim leading prose
            const triggers = ['located in', 'based in', 'out of', 'office in', 'serving', 'in', 'at', 'from'];
            const lower = rawText.toLowerCase();
            for (const trigger of triggers) {
                const idx = lower.indexOf(trigger + ' ');
                if (idx === -1) continue;
                const after = rawText.substring(idx + trigger.length + 1).trim();
                // Trim to first capital letter to strip leading lowercase prose
                const cleaned = after.replace(/^[^A-Z]+/, '');
                if (!cleaned) continue;
                const m = cleaned.match(/^([A-Z][a-zA-Z\s,]{1,50}?)(?:\s+(?:with|and|for|since|I|we|my|our|—|–|-|\.|$))/);
                if (m) {
                    let loc = m[1].trim().replace(/[.,]+$/, '');
                    // Validate first word of location is not an invalid city word
                    const firstWord = loc.split(/[\s,]/)[0].toLowerCase();
                    if (loc.length >= 2 && !compassDirs.test(loc) && !INVALID_CITY_WORDS.has(firstWord)) return loc;
                }
            }

            // 5. Fallback: bare state abbreviation
            const states = new RegExp('\\b(' + stateAbbrs + ')\\b');
            const stateMatch = rawText.match(states);
            if (stateMatch && !compassDirs.test(stateMatch[0])) return stateMatch[0];
            return null;
        }

        static extractAddress(rawText) {
            // Try to extract a full street address line
            // Pattern 1: Standard street suffix (Street, Ave, Blvd, etc.)
            // Helper: check if number is preceded by a context word (not a real street number)
            const isContextNumber = (text, matchIndex) => {
                const before = text.substring(Math.max(0, matchIndex - 40), matchIndex);
                const beforeLower = before.toLowerCase();

                // Explicit address context words — always allow
                if (/\b(address|office|located at|location is|suite)\b/.test(beforeLower)) return false;

                // Hyphen immediately before the digit = document code (HUD-1, Form-1099) — reject
                if (before.slice(-1) === '-') return true;

                // Quantity / statistical context — reject
                if (/\b(over|for|about|than|nearly|approximately|top|been|was|are|of|with|from|since)\s*$/.test(beforeLower)) return true;

                return false;
            };

            const addrRegex = /(\d{1,6}\s+[a-zA-Z][a-zA-Z\s.]{1,50}?(?:Street|Avenue|Boulevard|Drive|Road|Lane|Highway|Court|Place|Circle|Trail|Parkway|\bSt|\bAve|\bBlvd|\bDr|\bRd|\bLn|\bHwy|\bCt|\bPl|\bCir|\bTrl|\bPkwy)\.?[,]?\s*(?:(?:Suite|Ste|Apt|Unit|#)\s*\w+)?)/gi;
            // Helper: title-case an address string (capitalize first letter of each word except suite/apt numbers)
            const titleCaseAddr = (addr) => addr.replace(/\b([a-zA-Z]+)\b/g, w => {
                const lower = w.toLowerCase();
                // Keep short prepositions lowercase unless first word
                if (['of', 'the', 'and', 'in', 'at'].includes(lower)) return lower;
                return w.charAt(0).toUpperCase() + w.slice(1).toLowerCase();
            });

            let addrMatch;
            while ((addrMatch = addrRegex.exec(rawText)) !== null) {
                if (isContextNumber(rawText, addrMatch.index)) continue;

                // Reject if the "street name" begins with a document/legal term
                const FAKE_STREET_WORDS = new Set([
                    'settlement', 'statement', 'authorization', 'agreement', 'estimate',
                    'disclosure', 'contract', 'order', 'modification', 'amendment',
                    'provision', 'obligation', 'exhibit', 'section', 'article', 'hud', 'form'
                ]);
                const streetNameFirstWord = addrMatch[1]
                    .replace(/^\d+\s+/, '')
                    .split(/\s+/)[0]
                    .toLowerCase();
                if (FAKE_STREET_WORDS.has(streetNameFirstWord)) continue;

                return titleCaseAddr(addrMatch[1].trim().replace(/[.,]+$/, ''));
            }

            // Pattern 2: Address with Suite but no standard suffix (e.g., "2801 Buford Highway, NE Suite 480")
            const suiteMatch = rawText.match(/(\d{1,6}\s+[a-zA-Z][a-zA-Z\s.,]{3,60}(?:Suite|Ste|Apt|Unit|#)\s*\w+)/i);
            if (suiteMatch && !isContextNumber(rawText, suiteMatch.index)) {
                return titleCaseAddr(suiteMatch[1].trim().replace(/[.,]+$/, ''));
            }
            
            // Pattern 3: Just a number + street name before city/state
            const simpleMatch = rawText.match(/(\d{1,6}\s+[a-zA-Z][a-zA-Z\s.]+?)(?=\s+[a-zA-Z][a-z]+,?\s*(?:Alabama|Alaska|Arizona|Arkansas|California|Colorado|Connecticut|Delaware|Florida|Georgia|Hawaii|Idaho|Illinois|Indiana|Iowa|Kansas|Kentucky|Louisiana|Maine|Maryland|Massachusetts|Michigan|Minnesota|Mississippi|Missouri|Montana|Nebraska|Nevada|New Hampshire|New Jersey|New Mexico|New York|North Carolina|North Dakota|Ohio|Oklahoma|Oregon|Pennsylvania|Rhode Island|South Carolina|South Dakota|Tennessee|Texas|Utah|Vermont|Virginia|Washington|West Virginia|Wisconsin|Wyoming|AL|AK|AZ|AR|CA|CO|CT|DE|FL|GA|HI|ID|IL|IN|IA|KS|KY|LA|ME|MD|MA|MI|MN|MS|MO|MT|NE|NV|NH|NJ|NM|NY|NC|ND|OH|OK|OR|PA|RI|SC|SD|TN|TX|UT|VT|VA|WA|WV|WI|WY))/i);
            if (simpleMatch) return titleCaseAddr(simpleMatch[1].trim().replace(/[.,]+$/, ''));
            
            return null;
        }

        static extractYearsExperience(rawText) {
            const numWords = { one:1, two:2, three:3, four:4, five:5, six:6, seven:7, eight:8, nine:9, ten:10, fifteen:15, twenty:20, thirty:30 };
            // Find all "X years" matches with surrounding context
            const yearPattern = /(?:over\s+|about\s+|approximately\s+|nearly\s+|going\s+on\s+(?:about\s+)?)?(\d+)\+?\s*years?\b/gi;
            const matches = [];
            let ym;
            while ((ym = yearPattern.exec(rawText)) !== null) {
                const years = parseInt(ym[1]);
                if (years < 1 || years > 100) continue;

                // "X years old" is an age, not years of professional experience — skip it
                const textAfterMatch = rawText
                    .substring(ym.index + ym[0].length, ym.index + ym[0].length + 8)
                    .toLowerCase()
                    .trim();
                if (textAfterMatch.startsWith('old')) continue;

                const start = Math.max(0, ym.index - 60);
                const ctx = rawText.substring(start, ym.index + ym[0].length + 30).toLowerCase();
                // Score: present-tense / current-business signals get positive score
                let score = 0;
                if (/(?:i'?ve been|we'?ve been|been in business|practicing for|in business|open for|serving for|experience|established|since|going on)/i.test(ctx)) score += 10;
                if (/(?:over|more than|nearly|about|approximately)/i.test(ctx)) score += 5;
                // Past-tense / prior-employer signals get negative score
                if (/(?:had been|worked there|was there|spent \d|at .{3,20} for|leaving|left|after .{3,15} years?)/i.test(ctx)) score -= 15;
                if (/(?:senior associate|previous|prior|former|old job|before .{0,10}(?:starting|founding|opening))/i.test(ctx)) score -= 10;
                if (/\byears?\s+old\b/i.test(ctx)) score -= 30;
                // Extra penalty if both past-tense AND prior-employer signals found
                if (/(?:leaving|left|after leaving)/i.test(ctx) && /(?:senior|associate|partner|where)/i.test(ctx)) score -= 20;
                matches.push({ years, score, index: ym.index });
            }
            // Word-based numbers
            for (const [word, num] of Object.entries(numWords)) {
                const idx = rawText.toLowerCase().indexOf(word + ' year');
                if (idx !== -1) {
                    const start = Math.max(0, idx - 60);
                    const ctx = rawText.substring(start, idx + word.length + 20).toLowerCase();
                    let score = 0;
                    if (/(?:i'?ve been|we'?ve been|been in business|practicing|experience)/i.test(ctx)) score += 10;
                    if (/(?:had been|worked there|was there|leaving|left)/i.test(ctx)) score -= 15;
                    matches.push({ years: num, score, index: idx });
                }
            }
            if (matches.length === 0) return null;
            // Filter out clearly past-tense matches
            const viable = matches.filter(m => m.score >= 0);
            if (viable.length > 0) {
                // Among viable, pick highest score; ties broken by larger number
                viable.sort((a, b) => b.score - a.score || b.years - a.years);
                return viable[0].years;
            }
            // If all are negative-scored and strongly so, return null (all are past-employer refs)
            const bestNeg = matches.reduce((best, m) => m.score > best.score ? m : best, matches[0]);
            if (bestNeg.score <= -10) return null;
            // Mildly negative — prefer the larger number (more likely current business)
            matches.sort((a, b) => b.years - a.years);
            return matches[0].years;
        }

        static extractHours(rawText) {
            const DAY_ABBR = { 'monday': 'Mon', 'tuesday': 'Tue', 'wednesday': 'Wed', 'thursday': 'Thu', 'friday': 'Fri', 'saturday': 'Sat', 'sunday': 'Sun', 'mon': 'Mon', 'tue': 'Tue', 'tues': 'Tue', 'wed': 'Wed', 'thu': 'Thu', 'thurs': 'Thu', 'fri': 'Fri', 'sat': 'Sat', 'sun': 'Sun' };
            const dayPattern = '(?:monday|tuesday|wednesday|thursday|friday|saturday|sunday|mon|tue(?:s)?|wed|thu(?:rs)?|fri|sat|sun)';
            const timePattern = '(\\d{1,2}(?::\\d{2})?\\s*(?:am|pm))';

            // Pattern 1: "DayA through/to DayB TimeA to TimeB" (e.g. "tuesday through saturday 10am to 7pm")
            const dayRangeTime = rawText.match(new RegExp('(' + dayPattern + ')\\s+(?:through|thru|to|-)\\s+(' + dayPattern + ')\\s+' + timePattern + '\\s*(?:to|-)\\s*' + timePattern, 'i'));
            if (dayRangeTime) {
                const d1 = DAY_ABBR[dayRangeTime[1].toLowerCase()] || dayRangeTime[1];
                const d2 = DAY_ABBR[dayRangeTime[2].toLowerCase()] || dayRangeTime[2];
                const t1 = dayRangeTime[3].replace(/\s+/g, '').toUpperCase();
                const t2 = dayRangeTime[4].replace(/\s+/g, '').toUpperCase();
                let result = `${d1}-${d2}: ${t1}-${t2}`;
                // Check for "sundays by appointment" or similar addendum
                const byAppt = rawText.match(new RegExp('(' + dayPattern + ')s?\\s+by\\s+appointment', 'i'));
                if (byAppt) {
                    const apptDay = DAY_ABBR[byAppt[1].toLowerCase()] || byAppt[1];
                    result += `, ${apptDay} by appointment`;
                }
                return result;
            }

            // Pattern 2: "Mon-Fri 9AM to 6PM" or "Mon-Fri: 9AM-6PM"
            const monFriPattern = rawText.match(/(?:mon(?:day)?[\s-]*(?:through|thru|to|-)?\s*fri(?:day)?)[:\s]+([\d:]+\s*(?:am|pm)\s*(?:to|-)\s*[\d:]+\s*(?:am|pm))/i);
            if (monFriPattern) {
                return 'Mon-Fri: ' + monFriPattern[1].replace(/\s+/g, '').replace(/to/i, '-').toUpperCase();
            }
            
            // Pattern 3: "we're open Mon-Fri 9AM to 6PM"
            const openPattern = rawText.match(/(?:open|hours)[:\s]+(?:mon[\w]*[\s-]*(?:to|-)?\s*fri[\w]*)?[:\s]*([\d:]+\s*(?:am|pm)\s*(?:to|-)\s*[\d:]+\s*(?:am|pm))/i);
            if (openPattern) {
                return 'Mon-Fri: ' + openPattern[1].replace(/\s+/g, '').replace(/to/i, '-').toUpperCase();
            }
            
            // Pattern 4: Just time range with am/pm
            const timeRange = rawText.match(/(\d{1,2}(?::\d{2})?\s*(?:am|pm)\s*(?:to|-)\s*\d{1,2}(?::\d{2})?\s*(?:am|pm))/i);
            if (timeRange) {
                return timeRange[1].replace(/\s+/g, '').replace(/to/i, '-').toUpperCase();
            }
            
            // Pattern 5: 24/7
            if (/24\s*\/\s*7|24\s*hours/i.test(rawText)) {
                return '24/7';
            }
            
            return null;
        }

        static extractTagline(rawText) {
            // Strategy 1: Quoted tagline
            const m = rawText.match(/["']([^"']{10,80})["']/);
            if (m) {
                const words = m[1].trim().split(/\s+/);
                if (words.length >= 3 && words.length <= 15) return m[1].trim();
            }
            // Strategy 2: "our tagline/motto/slogan is X" (unquoted)
            const triggerMatch = rawText.match(/(?:our\s+)?(?:tagline|motto|slogan|mantra)\s+is\s+(.+?)(?:\s+(?:we|i|our|my|phone|email|open|the|and\s+we)\b|[.!?]|$)/i);
            if (triggerMatch) {
                const tag = triggerMatch[1].trim().replace(/[.,]+$/, '');
                const words = tag.split(/\s+/);
                if (words.length >= 3 && words.length <= 15) {
                    return IntentEngine.toTitleCase(tag);
                }
            }

            return null;
        }

        static extractTitle(tokens, rawText) {
            const lower = rawText.toLowerCase();
            // Check for explicit title keywords first
            const titleMap = [
                { keywords: ['attorney', 'lawyer'], title: 'Attorney' },
                { keywords: ['physical therapist'], title: 'Physical Therapist' },
                { keywords: ['therapist'], title: 'Therapist' },
                { keywords: ['doctor', 'dr.', 'dr '], title: 'Doctor' },
                { keywords: ['dentist'], title: 'Dentist' },
                { keywords: ['founder'], title: 'Founder' },
                { keywords: ['ceo'], title: 'CEO' },
                { keywords: ['owner'], title: 'Owner' },
                { keywords: ['stylist'], title: 'Stylist' },
                { keywords: ['chef'], title: 'Chef' },
                { keywords: ['broker'], title: 'Broker' },
                { keywords: ['agent'], title: 'Agent' },
                { keywords: ['consultant'], title: 'Consultant' },
                { keywords: ['specialist'], title: 'Specialist' },
                { keywords: ['contractor'], title: 'Contractor' },
                { keywords: ['technician'], title: 'Technician' },
                { keywords: ['manager'], title: 'Manager' },
                { keywords: ['director'], title: 'Director' },
                { keywords: ['partner'], title: 'Partner' },
                { keywords: ['principal'], title: 'Principal' }
            ];
            for (const { keywords, title } of titleMap) {
                if (keywords.some(k => lower.includes(k))) return title;
            }
            // Infer title from ownership phrases
            if (/\b(i\s+own|i\s+run)\b/i.test(lower)) return 'Owner';
            if (/\b(i\s+started|i\s+founded|i\s+opened|i\s+launched)\b/i.test(lower)) return 'Founder';
            if (/\b(my\s+own\s+(?:studio|salon|shop|clinic|office|practice|business))\b/i.test(lower)) return 'Owner';
            if (/\b(i'?ve\s+been\s+doing\s+hair|doing\s+hair\s+for)\b/i.test(lower)) return 'Stylist & Owner';
            if (/\b(practic(?:e|ing)\s+(?:in\s+)?[a-z\s]+\s+law|practic(?:e|ing)\s+law)\b/i.test(lower)) return 'Attorney';
            return null;
        }

        static extractPersonName(rawText) {
            const lower = rawText.toLowerCase();
            const titleContexts = ['attorney', 'lawyer', 'owner', 'founder', 'ceo', 'stylist', 'dr\\.?', 'partner', 'director', 'manager', 'chef', 'agent', 'broker', 'therapist', 'consultant', 'specialist', 'my name is', 'i am', "i'm"];

            // Blocklist of common English words that are not names
            const NON_NAME_WORDS = new Set(['and','left','right','from','came','trim','felt','like','been','said',
                'just','that','this','with','have','good','best','only','very','also','back','done','open','love',
                'whole','the','but','for','not','even','went','made','here','there','then','when','what','your',
                'they','them','will','would','could','should','into','over','after','before','about','some','more']);

            // Strategy 1: "my name is X" / "i'm X" / "i am X" (works for lowercase input too)
            // Use word boundaries to prevent mid-word matches (e.g. "trim" matching "i'm")
            const nameTriggers = [
                /(?:my\s+name\s+is|\bi'?m\b|\bi\s+am\b)\s+([a-zA-Z]{2,15})\s+([a-zA-Z]{2,20})/i,
                /(?:\bname\s+is\b)\s+([a-zA-Z]{2,15})\s+([a-zA-Z]{2,20})/i
            ];
            for (const pattern of nameTriggers) {
                const m = rawText.match(pattern);
                if (m) {
                    const first = m[1].charAt(0).toUpperCase() + m[1].slice(1).toLowerCase();
                    const last = m[2].charAt(0).toUpperCase() + m[2].slice(1).toLowerCase();
                    // Validate against blocklist — skip if either word is a common non-name word
                    if (NON_NAME_WORDS.has(m[1].toLowerCase()) || NON_NAME_WORDS.has(m[2].toLowerCase())) {
                        continue; // Fall through to next strategy
                    }
                    return first + ' ' + last;
                }
            }

            // Strategy 2: "Dr. X Y" pattern
            const drPattern = /\bDr\.?\s+([A-Z][a-z]{1,15})\s+([A-Z][a-z]{1,20})/;
            const drMatch = rawText.match(drPattern);
            if (drMatch) return drMatch[1] + ' ' + drMatch[2];

            // Strategy 2b: "Attorney FirstName LastName" — strip honorific
            const attorneyPattern = /\bAttorney\s+([A-Z][a-z]{1,15})\s+([A-Z][a-z]{1,20})/;
            const attMatch = rawText.match(attorneyPattern);
            if (attMatch) return attMatch[1] + ' ' + attMatch[2];

            // Strategy 3: Standard capitalized "FirstName LastName" with filters
            const geoSkipPairs = [
                'Real Estate', 'Law Firm', 'Law Group', 'Law Office', 'Suite One',
                'Metro Atlanta', 'North Fulton', 'Northern Kentucky', 'Washington Lee',
                'New Orleans', 'New York', 'New Jersey', 'New Mexico', 'New Hampshire',
                'San Francisco', 'San Diego', 'San Antonio', 'San Jose', 'Santa Monica',
                'Las Vegas', 'Los Angeles', 'Fort Worth', 'Fort Lauderdale',
                'Salt Lake', 'Grand Rapids', 'Little Rock', 'Baton Rouge',
                'Des Moines', 'El Paso', 'Corpus Christi', 'Palm Beach',
                'Sandy Springs', 'Sandy Hook', 'Cedar Rapids', 'Mount Pleasant', 'Piedmont Avenue', 'Piedmont Ave',
                'West Palm', 'East Point', 'North Carolina', 'South Carolina',
                'North Dakota', 'South Dakota', 'West Virginia',
                'Southern California', 'Southern Table', 'Northern Virginia',
                'Physical Therapy', 'Physical Therapist', 'American Physical',
                'Arizona Health', 'Beauty Studio', 'Business Law', 'Business Formation',
                // Legal practice area pairs
                'Personal Injury', 'Worker Compensation', 'Workers Compensation',
                'Consumer Protection', 'Criminal Defense', 'Family Law',
                'Estate Planning', 'Debt Relief', 'Civil Litigation',
                'Corporate Law', 'Intellectual Property', 'Employment Law',
                'Social Security', 'Medical Malpractice', 'Wrongful Death',
                'Metropolitan Area', 'Combined Experience', 'Legal Services',
                'Click Here', 'Illinois Side', 'Missouri Side', 'St Louis', 'St Charles',
                'Jefferson County', 'Madison County', 'St Clair'
            ];
            const geoSkipSet = new Set(geoSkipPairs.map(s => s.toLowerCase()));

            // Professional terms that disqualify a name candidate
            const PROFESSIONAL_TERM_WORDS = new Set([
                'injury', 'compensation', 'protection', 'defense', 'bankruptcy',
                'litigation', 'negligence', 'liability', 'malpractice', 'settlement',
                'relief', 'recovery', 'services', 'solutions', 'county', 'city',
                'side', 'area', 'click', 'here', 'combined', 'experience',
                'missouri', 'illinois', 'metro', 'metropolitan', 'personal', 'criminal',
                'civil', 'corporate', 'medical', 'wrongful', 'social', 'intellectual'
            ]);

            const namePattern = /([A-Z][a-z]{1,15})\s+([A-Z][a-z]{1,20})/g;
            const candidates = [];
            let nm;
            while ((nm = namePattern.exec(rawText)) !== null) {
                const full = nm[1] + ' ' + nm[2];
                // Skip known geographic / non-name pairs
                if (geoSkipSet.has(full.toLowerCase())) continue;
                // Skip if either word is a professional/legal term
                const firstWord = nm[1].toLowerCase();
                const lastWord = nm[2].toLowerCase();
                if (PROFESSIONAL_TERM_WORDS.has(firstWord) || PROFESSIONAL_TERM_WORDS.has(lastWord)) continue;
                // Skip if followed by ", STATE" pattern (it's a city)
                const afterName = rawText.substring(nm.index + full.length, nm.index + full.length + 30);
                if (/^\s*,\s*([A-Z]{2}|Alabama|Alaska|Arizona|Arkansas|California|Colorado|Connecticut|Delaware|Florida|Georgia|Hawaii|Idaho|Illinois|Indiana|Iowa|Kansas|Kentucky|Louisiana|Maine|Maryland|Massachusetts|Michigan|Minnesota|Mississippi|Missouri|Montana|Nebraska|Nevada|Tennessee|Texas|Utah|Vermont|Virginia|Washington|Wisconsin|Wyoming)\b/.test(afterName)) continue;
                // Skip if preceded by preposition (in/at/from/near/outside) — likely a place
                const beforeStart = Math.max(0, nm.index - 15);
                const beforeText = rawText.substring(beforeStart, nm.index).trim().toLowerCase();
                if (/\b(in|at|from|near|outside|around|of|to)\s*$/.test(beforeText)) continue;

                candidates.push({ name: full, index: nm.index });
            }
            if (candidates.length === 0) return null;

            // Prefer a name near a title keyword
            for (const c of candidates) {
                const nearby = lower.substring(Math.max(0, c.index - 50), c.index + c.name.length + 50);
                if (titleContexts.some(t => new RegExp('\\b' + t + '\\b', 'i').test(nearby))) {
                    return c.name;
                }
            }

            // Only return a name if the text contains first-person signals or named-person pattern
            // Otherwise this is likely a third-party "about us" page with no named individual
            const hasFirstPerson = /\b(i|my|me|i've|i'm|i am|my name)\b/i.test(rawText);
            const hasNamedPerson = /\b(attorney|owner|founder|dr\.?|partner)\s+[A-Z]/i.test(rawText);
            if (hasFirstPerson || hasNamedPerson) return candidates[0].name;
            return null; // No confident name — don't guess
        }

        static detectIndustry(text, tokens) {
            const first20 = tokens.slice(0, 20);
            const scores = {};

            for (const [industry, config] of Object.entries(COLOR_SCHEMES)) {
                let score = 0;
                const seen = {};
                for (const keyword of config.keywords) {
                    const kwTokens = keyword.split(/\s+/);
                    const isMultiWord = kwTokens.length > 1;

                    if (isMultiWord ? text.includes(keyword) : tokens.includes(keyword)) {
                        let s = 1;
                        // 2x multiplier if in first 20 words
                        if (isMultiWord ? first20.join(' ').includes(keyword) : first20.includes(keyword)) s *= 2;
                        // 1.5x per repeat
                        if (seen[keyword]) s *= 1.5;
                        seen[keyword] = true;
                        score += s;
                    }
                }
                scores[industry] = score;
            }

            // Tiebreaker: if both lawyers and real-estate score high, prefer lawyers
            if ((scores['lawyers'] || 0) >= 2 && (scores['real-estate'] || 0) >= 2) {
                return 'lawyers';
            }

            let bestMatch = null;
            let maxScore = 0;
            for (const [industry, score] of Object.entries(scores)) {
                if (score > maxScore) { maxScore = score; bestMatch = industry; }
            }
            return maxScore >= 2 ? bestMatch : null;
        }

        // ---- SERVICE EXTRACTION ----

        static SERVICE_ICON_MAP = [
            { keywords: ['criminal', 'defense', 'dui', 'felony'], icon: 'fas fa-gavel' },
            { keywords: ['real estate', 'closing', 'title', 'property', 'refinance'], icon: 'fas fa-home' },
            { keywords: ['business', 'corporate', 'contract', 'formation', 'llc', 'merger'], icon: 'fas fa-briefcase' },
            { keywords: ['family', 'divorce', 'custody', 'adoption'], icon: 'fas fa-users' },
            { keywords: ['will', 'estate planning', 'probate', 'trust'], icon: 'fas fa-scroll' },
            { keywords: ['personal injury', 'accident', 'injury'], icon: 'fas fa-ambulance' },
            { keywords: ['immigration'], icon: 'fas fa-globe' },
            { keywords: ['bankruptcy', 'debt'], icon: 'fas fa-file-invoice-dollar' },
            { keywords: ['employment', 'labor'], icon: 'fas fa-id-badge' },
            { keywords: ['ac', 'air conditioning', 'cooling'], icon: 'fas fa-snowflake' },
            { keywords: ['heat', 'furnace', 'boiler'], icon: 'fas fa-fire' },
            { keywords: ['duct', 'ventilation', 'vent'], icon: 'fas fa-wind' },
            { keywords: ['maintenance', 'tune-up', 'inspection'], icon: 'fas fa-tools' },
            { keywords: ['hair', 'cut', 'color', 'highlights', 'extensions'], icon: 'fas fa-cut' },
            { keywords: ['nail', 'manicure', 'pedicure', 'full set'], icon: 'fas fa-hand-sparkles' },
            { keywords: ['facial', 'skin', 'wax', 'tinting'], icon: 'fas fa-spa' },
            { keywords: ['lash', 'brow'], icon: 'fas fa-eye' },
            { keywords: ['therapy', 'physical therapy', 'rehab'], icon: 'fas fa-running' },
            { keywords: ['mental health', 'counseling', 'psychology'], icon: 'fas fa-brain' },
            { keywords: ['massage'], icon: 'fas fa-hands' },
            { keywords: ['catering', 'event'], icon: 'fas fa-utensils' },
            { keywords: ['delivery', 'takeout'], icon: 'fas fa-motorcycle' },
            { keywords: ['dine', 'dining', 'sit-in'], icon: 'fas fa-concierge-bell' },
            { keywords: ['consult'], icon: 'fas fa-comments' },
            { keywords: ['training', 'class', 'workshop'], icon: 'fas fa-chalkboard-teacher' },
            { keywords: ['repair', 'fix'], icon: 'fas fa-wrench' },
            { keywords: ['install', 'installation'], icon: 'fas fa-hammer' },
        ];

        static getServiceIcon(title) {
            const lower = title.toLowerCase();
            for (const { keywords, icon } of IntentEngine.SERVICE_ICON_MAP) {
                if (keywords.some(k => lower.includes(k))) return icon;
            }
            return 'fas fa-check-circle';
        }

        static generateServiceFeatures(title) {
            const lower = title.toLowerCase();
            const featureMap = {
                'hair': ['Custom styling', 'Color consultation', 'Damage repair'],
                'color': ['Full color', 'Touch-ups', 'Color correction'],
                'highlights': ['Foil highlights', 'Balayage', 'Dimensional color'],
                'balayage': ['Hand-painted color', 'Natural gradient', 'Low maintenance'],
                'extensions': ['Tape-in extensions', 'Sew-in weaves', 'Custom blending'],
                'lash': ['Lash lift & tint', 'Volume lashes', 'Natural look'],
                'brow': ['Brow shaping', 'Lamination', 'Tinting'],
                'nail': ['Gel polish', 'Nail art', 'Full sets'],
                'acrylic': ['Full sets', 'Fills', 'Custom designs'],
                'cut': ['Precision cuts', 'Layered styles', 'Consultation included'],
                'spa': ['Deep relaxation', 'Skin care', 'Aromatherapy'],
                'facial': ['Deep cleansing', 'Anti-aging', 'Hydration therapy'],
                'massage': ['Swedish massage', 'Deep tissue', 'Hot stone'],
                'wax': ['Full body waxing', 'Facial waxing', 'Gentle formulas'],
                'makeup': ['Bridal makeup', 'Special events', 'Airbrush available'],
                'natural': ['Protective styling', 'Moisture treatments', 'Healthy hair care'],
                'protective': ['Braids & twists', 'Silk press', 'Low manipulation'],
                'defense': ['Case evaluation', 'Court representation', 'Plea negotiation'],
                'estate': ['Property transfers', 'Title searches', 'Closing services'],
                'injury': ['Free consultation', 'No win no fee', 'Maximum compensation'],
                'divorce': ['Mediation', 'Asset division', 'Child custody'],
                'repair': ['Same-day service', 'All brands', 'Warranty included'],
                'install': ['Professional installation', 'Code compliant', 'Free estimate'],
                'maintenance': ['Scheduled service', 'Inspections', 'Preventive care'],
            };
            for (const [key, features] of Object.entries(featureMap)) {
                if (lower.includes(key)) return features;
            }
            return ['Professional service', 'Personalized approach', 'Quality results'];
        }

        static splitServiceList(raw) {
            const PROTECTED_PHRASES = [
                'natural hair care',
                'personal injury',
                'real estate',
                'physical therapy',
                'mental health',
                'customer service'
            ];
            let normalized = raw;
            for (const phrase of PROTECTED_PHRASES) {
                const token = phrase.replace(/\s+/g, '_');
                normalized = normalized.replace(new RegExp(`\\b${phrase.replace(/\s+/g, '\\s+')}\\b`, 'ig'), token);
            }
            normalized = normalized.replace(/\beverything\s+from\s+/gi, '');

            return normalized
                .split(/,|;|\band\b|\n|•|–|-(?=\s+[A-Za-z])/)
                .map(s => s.trim())
                .map(s => s.replace(/_/g, ' '))
                .filter(s => s.length > 2 && s.length < 80)
                .filter(s => !/^(the|a|an|our|my|we|i|it|is|are|was|to|for|from|everything)$/i.test(s))
                .filter(s => {
                    // Reject items that look like universities, city abbreviations,
                    // biographical fragments, or other non-service content
                    const SERVICE_JUNK = [
                        /university/i, /college/i, /\binstitute\b/i, /\bschool\b/i,
                        /^\s*[A-Z]{2,4}\s*$/,
                        /\b\d{2,4}\b/,
                        /snowstorm/i, /\bnative\b/i, /\bborn\b/i, /\bgrew\b/i,
                        /rotary/i, /\bassociation\b/i, /\bclub\b/i, /\bboard\b/i,
                        /grandchildren/i, /receptionist/i, /\bdogs?\b/i, /\bblood\b/i
                    ];
                    return !SERVICE_JUNK.some(p => p.test(s));
                });
        }

        static extractServices(rawText) {
            // Stop boundary: common phrases that signal end of service list in run-on text
            const STOP = '(?:\\.|!|\\?|\\bwe\\s+(?:specialize|have|are|also|offer)|\\bour\\b|\\bopen\\b|\\bphone\\b|\\bemail\\b|\\bhours\\b|\\bserving\\b|\\bclients?\\b|\\bcustomers?\\b|\\bsatisfaction\\b|\\bsince\\b|\\byears?\\b|\\bexperience\\b|\\bstarted\\b|$)';
            const triggers = [
                new RegExp('we\\s+(?:offer|provide|do|handle|focus on)\\s+(.+?)' + STOP, 'i'),
                new RegExp('(?:we do|i do)\\s+(?:everything(?:\\s+from)?\\s+)?(.+?)' + STOP, 'i'),
                new RegExp('we\\s+specialize\\s+in\\s+(.+?)' + STOP, 'i'),
                new RegExp('our\\s+services?\\s+(?:include|are|cover)\\s+(.+?)' + STOP, 'i'),
                new RegExp('(?:services?|practice areas?|specialt(?:y|ies))[:\\s]+(.+?)' + STOP, 'i'),
                new RegExp('(?:including|such as|like)\\s+(.+?)' + STOP, 'i')
            ];
            const collectedItems = [];
            const pushServiceItems = (rawList) => {
                const items = IntentEngine.splitServiceList(rawList)
                    .filter(s => s.split(/\s+/).length <= 6);
                collectedItems.push(...items);
            };

            for (const trigger of triggers) {
                const m = rawText.match(trigger);
                if (m && m[1]) {
                    pushServiceItems(m[1]);
                }
            }

            // "from X to Y" — only treat as a service pair when both parts are short phrases
            const fromToMatch = rawText.match(/\bfrom\s+(.+?)\s+to\s+(.+?)(?:\.|,|$)/i);
            if (fromToMatch) {
                const fromPart = fromToMatch[1].trim();
                const toPart = fromToMatch[2].trim();
                if (fromPart.split(/\s+/).length <= 4 && toPart.split(/\s+/).length <= 4) {
                    pushServiceItems(fromPart + ', ' + toPart);
                }
            }

            if (collectedItems.length < 2) return null;

            const seen = new Set();
            const uniqueItems = [];
            for (const item of collectedItems) {
                const normalized = item.toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
                if (!normalized || seen.has(normalized)) continue;
                seen.add(normalized);
                uniqueItems.push(item);
            }

            if (uniqueItems.length < 2) return null;

            return uniqueItems.slice(0, 6).map(title => {
                const clean = IntentEngine.toTitleCase(title.trim());
                const slug = clean.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
                return {
                    icon: IntentEngine.getServiceIcon(clean),
                    title: clean,
                    slug,
                    description: `Professional ${clean.toLowerCase()} services tailored to your needs.`,
                    features: IntentEngine.generateServiceFeatures(clean)
                };
            });
        }

        // ---- STATS EXTRACTION ----

        static extractStats(rawText) {
            const stats = {};
            const years = IntentEngine.extractYearsExperience(rawText);
            if (years) stats.years_experience = years;

            const casesPatterns = [
                /(\d[\d,]+)\+?\s*(?:cases|clients|matters|transactions|closings|cases handled)/i,
                /handled\s+(?:over\s+)?(\d[\d,]+)\+?\s*(?:cases|clients|matters)/i,
                /(?:served|helped|represented|assisted)\s+(?:over\s+)?(\d[\d,]+)\+?\s*(?:clients|people|families|customers|patients)/i,
                /thousands\s+of\s+(?:clients|cases|patients|customers)/i,
            ];
            for (const p of casesPatterns) {
                const m = rawText.match(p);
                if (m) {
                    if (m[0].toLowerCase().includes('thousands')) {
                        stats.cases_won = 1000;
                    } else if (m[1]) {
                        stats.cases_won = parseInt(m[1].replace(/,/g, ''));
                    }
                    break;
                }
            }

            const ratePatterns = [
                /(\d{2,3})%\s*(?:success|win|favorable|satisfaction|approval)/i,
                /(\d{2,3})\s*(?:percent|pct)\s*(?:success|win|favorable|satisfaction|approval)/i,
                /(?:success|win|favorable|satisfaction)\s+(?:rate\s+)?(?:of\s+)?(\d{2,3})(?:%|\s*percent)/i,
            ];
            for (const p of ratePatterns) {
                const m = rawText.match(p);
                if (m) { stats.success_rate = parseInt(m[1]); break; }
            }

            return Object.keys(stats).length > 0 ? stats : null;
        }

        // ---- ABOUT CREDENTIALS (title/subtitle shape) ----

        static ABOUT_CREDENTIAL_MAP = [
            { pattern: /bar\s+(?:certified|admitted|licensed)/i, icon: 'fas fa-certificate', title: 'Bar Certified Attorney', subtitle: 'Licensed attorney with Juris Doctor degree', badge: 'Bar Certified' },
            { pattern: /board[- ]?certified/i, icon: 'fas fa-user-md', title: 'Board Certified', subtitle: 'Nationally recognized professional certification', badge: 'Board Certified' },
            { pattern: /award[- ]?winning/i, icon: 'fas fa-trophy', title: 'Award-Winning Practice', subtitle: 'Recognized for excellence in the field', badge: 'Award-Winning' },
            { pattern: /licensed\s+(?:and\s+)?insured/i, icon: 'fas fa-shield-alt', title: 'Licensed & Insured', subtitle: 'Fully licensed and carrying proper insurance', badge: 'Licensed & Insured' },
            { pattern: /free\s+consult/i, icon: 'fas fa-comments', title: 'Free Consultation', subtitle: 'No-cost initial consultation for new clients', badge: 'Free Consultation' },
            { pattern: /former\s+prosecutor/i, icon: 'fas fa-gavel', title: 'Former Prosecutor', subtitle: 'Insider knowledge of how the prosecution thinks', badge: 'Former Prosecutor' },
            { pattern: /5[- ]?star/i, icon: 'fas fa-star', title: '5-Star Rated', subtitle: 'Top-rated by clients across review platforms', badge: '5-Star Rated' },
            { pattern: /satisfaction\s+guarant/i, icon: 'fas fa-thumbs-up', title: 'Satisfaction Guaranteed', subtitle: 'Committed to your complete satisfaction', badge: 'Satisfaction Guaranteed' },
            { pattern: /member\s+of\s+the\s+\w+/i, icon: 'fas fa-handshake', title: 'Professional Association Member', subtitle: 'Active member of recognized professional organizations', badge: 'Association Member' },
        ];

        static extractAboutCredentials(rawText, yearsExperience) {
            const found = [];
            const badges = [];
            for (const cred of IntentEngine.ABOUT_CREDENTIAL_MAP) {
                if (cred.pattern.test(rawText)) {
                    found.push({ icon: cred.icon, title: cred.title, subtitle: cred.subtitle });
                    badges.push(cred.badge);
                }
            }
            if (yearsExperience) {
                found.unshift({ icon: 'fas fa-clock', title: `${yearsExperience}+ Years Experience`, subtitle: `Over ${yearsExperience} years of dedicated professional service` });
                badges.unshift(`${yearsExperience}+ Years`);
            }
            return { credentials: found.slice(0, 3), badges: badges.slice(0, 4) };
        }

        static extractHeroCredentials(rawText, yearsExperience) {
            const heroShape = IntentEngine.ABOUT_CREDENTIAL_MAP
                .filter(c => c.pattern.test(rawText))
                .map(c => ({ icon: c.icon, text: c.badge }));
            if (yearsExperience) {
                heroShape.unshift({ icon: 'fas fa-clock', text: `${yearsExperience}+ Years Experience` });
            }
            return heroShape.slice(0, 3);
        }

        // ---- TESTIMONIAL GENERATION ----

        static TESTIMONIAL_TEMPLATES = {
            lawyers: [
                { name: 'James R.', text: '[Business] guided me through a complex legal matter with professionalism and clear communication.', type: 'Legal Client' },
                { name: 'Patricia M.', text: 'Outstanding representation from start to finish. [Business] achieved the best possible outcome.', type: 'Legal Client' },
                { name: 'David K.', text: 'Responsive, knowledgeable, and genuinely invested in my situation. Highly recommend [Business].', type: 'Legal Client' },
            ],
            beauty: [
                { name: 'Aaliyah T.', text: 'I love coming to [Business]! The team always makes me feel welcome and my hair has never looked better.', type: 'Salon Client' },
                { name: 'Renee S.', text: '[Business] is the only place I trust. Incredible results every single time.', type: 'Salon Client' },
            ],
            hvac: [
                { name: 'Mark H.', text: '[Business] came out the same day my AC went down. Fast, affordable, and totally professional.', type: 'Homeowner' },
                { name: 'Carla B.', text: 'Very impressed with [Business]. They explained exactly what was wrong and fixed it quickly.', type: 'Homeowner' },
            ],
            healthcare: [
                { name: 'Sandra L.', text: 'The team at [Business] genuinely cares about your recovery. I made more progress here than anywhere else.', type: 'Patient' },
                { name: 'Thomas W.', text: 'Excellent care and a supportive environment. [Business] made a huge difference in my quality of life.', type: 'Patient' },
            ],
            restaurant: [
                { name: 'Marcus J.', text: 'The food at [Business] is absolutely incredible. Portions are generous, flavors are perfect.', type: 'Diner' },
                { name: 'Yolanda P.', text: 'We used [Business] for our family reunion catering and it was a hit. Will be back!', type: 'Catering Client' },
            ],
            'real-estate': [
                { name: 'Sarah M.', text: '[Business] made the home buying process so smooth. Couldn\'t have asked for a better experience.', type: 'Home Buyer' },
                { name: 'Robert T.', text: 'Professional, responsive, and truly knowledgeable about the local market. Highly recommend [Business].', type: 'Seller' },
            ],
        };

        static buildTestimonials(industry, businessName) {
            const templates = IntentEngine.TESTIMONIAL_TEMPLATES[industry] || IntentEngine.TESTIMONIAL_TEMPLATES['lawyers'];
            return templates.map(t => ({
                ...t,
                text: t.text.replace(/\[Business\]/g, businessName || 'this team'),
                rating: 5
            }));
        }

        // ---- INDUSTRY-SPECIFIC BUILDERS ----

        static NAV_ICONS = {
            lawyers: 'fas fa-balance-scale', 'criminal-defense': 'fas fa-gavel', 'entertainment-law': 'fas fa-music',
            beauty: 'fas fa-spa', hvac: 'fas fa-wind', healthcare: 'fas fa-heartbeat',
            'real-estate': 'fas fa-home', restaurant: 'fas fa-utensils'
        };

        static CTA_PRIMARY_TEXT = {
            lawyers: 'Schedule Consultation', 'criminal-defense': 'Get a Free Defense Review',
            beauty: 'Book an Appointment', hvac: 'Request Service',
            healthcare: 'Book a Visit', restaurant: 'Contact Us', 'real-estate': 'Find Your Home'
        };

        static CONTACT_HEADINGS = {
            lawyers: 'Ready to Discuss Your Case?', 'criminal-defense': 'Get Your Defense Started Today',
            beauty: 'Book Your Appointment', hvac: 'Request a Service Call',
            healthcare: 'Schedule Your Visit', restaurant: 'Make a Reservation or Inquiry',
            'real-estate': 'Ready to Make a Move?'
        };

        static CONTACT_SUBHEADINGS = {
            lawyers: 'Contact us today for a free consultation',
            beauty: 'We would love to have you in the chair',
            hvac: 'Available for emergency calls and routine service',
            healthcare: 'Our team is ready to help you feel your best',
            restaurant: 'For reservations, catering, or general inquiries',
            'real-estate': 'Let\'s find the perfect property for you'
        };

        static SECTION_TITLES = {
            lawyers: 'Our Legal Services', 'criminal-defense': 'Practice Areas',
            beauty: 'Our Services', hvac: 'What We Do', healthcare: 'Our Treatments',
            restaurant: 'What We Serve', 'real-estate': 'How We Help'
        };

        static HERO_SECTION_TITLES = {
            lawyers: 'Trusted Legal Counsel', 'criminal-defense': 'Your Defense Starts Here',
            beauty: 'Welcome to Your Beauty Destination', hvac: 'Home Comfort Experts',
            healthcare: 'Caring for Your Health', restaurant: 'A Taste of Something Special',
            'real-estate': 'Find Your Perfect Property', 'entertainment-law': 'Protecting Creative Talent'
        };

        static HERO_SECTION_DESCRIPTIONS = {
            lawyers: 'Dedicated legal representation with a proven track record of success',
            'criminal-defense': 'Experienced defense attorney fighting for your rights and freedom',
            beauty: 'Premium beauty services in a relaxing, welcoming environment',
            hvac: 'Reliable heating, cooling, and ventilation services for your home and business',
            healthcare: 'Compassionate, personalized care focused on your recovery and wellness',
            restaurant: 'Fresh ingredients, bold flavors, and a dining experience you won\'t forget',
            'real-estate': 'Expert guidance through every step of your real estate journey',
            'entertainment-law': 'Legal expertise for artists, producers, and entertainment businesses'
        };

        static SERVICE_SECTION_DESCRIPTIONS = {
            lawyers: 'Comprehensive legal services tailored to protect your rights and interests',
            'criminal-defense': 'Aggressive defense strategies for every type of criminal charge',
            beauty: 'From head to toe, we offer a full range of beauty and wellness treatments',
            hvac: 'Complete HVAC solutions to keep your space comfortable year-round',
            healthcare: 'A full spectrum of treatments designed for your optimal health',
            restaurant: 'Something delicious for every taste and occasion',
            'real-estate': 'Full-service real estate solutions for buyers, sellers, and investors',
            'entertainment-law': 'Full-service legal representation for the entertainment industry'
        };

        static TESTIMONIAL_SECTION_TITLES = {
            lawyers: 'What Our Clients Say', beauty: 'Client Experiences',
            hvac: 'What Homeowners Are Saying', healthcare: 'Patient Stories',
            restaurant: 'What Our Guests Say', 'real-estate': 'Client Testimonials'
        };

        static buildPageTitle(businessName, industry, location) {
            const labels = {
                lawyers: 'Legal Services', 'criminal-defense': 'Criminal Defense Attorney',
                beauty: 'Hair & Beauty Salon', hvac: 'HVAC Services',
                healthcare: 'Rehabilitation & Wellness', restaurant: 'Restaurant',
                'real-estate': 'Real Estate', 'entertainment-law': 'Entertainment Law'
            };
            const label = labels[industry] || 'Professional Services';
            if (businessName && location) return `${businessName} – ${location} ${label}`;
            if (businessName) return `${businessName} – ${label}`;
            return label;
        }

        // ---- MASTER EXTRACTION ----

        static extractAll(text) {
            const tokens = IntentEngine.tokenize(text);
            const industry = IntentEngine.detectIndustry(text.toLowerCase(), tokens);
            const years = IntentEngine.extractYearsExperience(text);
            const businessName = IntentEngine.extractBusinessName(tokens, text);
            const personName = IntentEngine.extractPersonName(text);
            const location = IntentEngine.extractLocation(tokens, text);
            const bio = IntentEngine.extractBio(text, { businessName, personName, location, years, industry });
            return {
                businessName,
                personName,
                phone: IntentEngine.extractPhone(text),
                email: IntentEngine.extractEmail(text),
                location,
                address: IntentEngine.extractAddress(text),
                years,
                hours: IntentEngine.extractHours(text),
                tagline: IntentEngine.extractTagline(text),
                title: IntentEngine.extractTitle(tokens, text),
                industry,
                credentials: IntentEngine.extractCredentials(text),
                heroCredentials: IntentEngine.extractHeroCredentials(text, years),
                aboutCredentials: IntentEngine.extractAboutCredentials(text, years),
                specialties: IntentEngine.extractSpecialties(text.toLowerCase(), industry),
                bio,
                services: IntentEngine.extractServices(text),
                stats: IntentEngine.extractStats(text),
                testimonials: IntentEngine.buildTestimonials(industry, businessName),
            };
        }

        static extractCredentials(text) {
            const creds = [];
            const patterns = [
                { pattern: /bar\s+(?:certified|admitted|licensed)/i, icon: 'fas fa-certificate', text: 'Bar Certified' },
                { pattern: /former\s+prosecutor/i, icon: 'fas fa-gavel', text: 'Former Prosecutor' },
                { pattern: /licensed\s+(?:and\s+)?insured/i, icon: 'fas fa-shield-alt', text: 'Licensed & Insured' },
                { pattern: /licensed/i, icon: 'fas fa-certificate', text: 'Licensed Professional' },
                { pattern: /award[- ]?winning/i, icon: 'fas fa-trophy', text: 'Award-Winning' },
                { pattern: /5[- ]?star/i, icon: 'fas fa-star', text: '5-Star Rated' },
                { pattern: /certified/i, icon: 'fas fa-certificate', text: 'Certified Professional' },
                { pattern: /board[- ]?certified/i, icon: 'fas fa-user-md', text: 'Board Certified' },
                { pattern: /free\s+consult/i, icon: 'fas fa-comments', text: 'Free Consultation' },
                { pattern: /24\s*\/?\s*7/i, icon: 'fas fa-clock', text: '24/7 Available' },
                { pattern: /satisfaction\s+guarant/i, icon: 'fas fa-thumbs-up', text: 'Satisfaction Guaranteed' }
            ];
            patterns.forEach(({ pattern, icon, text: credText }) => {
                if (pattern.test(text)) creds.push({ icon, text: credText });
            });
            return creds;
        }

        static extractSpecialties(lowerText, industry) {
            const keywords = {
                lawyers: ['criminal', 'defense', 'dui', 'family', 'divorce', 'estate', 'business', 'corporate', 'real estate', 'personal injury', 'immigration', 'bankruptcy', 'tax', 'employment', 'closing', 'title search', 'refinance', 'settlement', 'chapter 7', 'chapter 13', 'debt relief', 'workers compensation', 'consumer protection'],
                'criminal-defense': ['criminal', 'defense', 'dui', 'felony', 'misdemeanor', 'drug', 'assault', 'theft', 'domestic violence', 'juvenile'],
                'entertainment-law': ['trademark', 'copyright', 'contract', 'licensing', 'royalty', 'music', 'entertainment', 'intellectual property'],
                beauty: ['hair', 'color', 'highlights', 'nails', 'facial', 'massage', 'waxing', 'makeup', 'extensions', 'lash', 'brow', 'pedicure', 'manicure'],
                hvac: ['ac', 'heating', 'furnace', 'duct', 'ventilation', 'installation', 'repair', 'maintenance', 'cooling'],
                healthcare: ['therapy', 'physical therapy', 'mental health', 'counseling', 'wellness', 'rehabilitation', 'chiropractic'],
                'real-estate': ['residential', 'commercial', 'rental', 'investment', 'property management', 'buying', 'selling', 'listing'],
                restaurant: ['dine-in', 'takeout', 'delivery', 'catering', 'brunch', 'lunch', 'dinner', 'breakfast']
            };
            return (keywords[industry] || []).filter(kw => lowerText.includes(kw));
        }

        static polishBio(rawText, extractedData = {}, options = {}) {
            if (!rawText || typeof rawText !== 'string') return '';

            const makeSentence = (s) => {
                const trimmed = s.trim();
                if (!trimmed) return '';
                return trimmed.charAt(0).toUpperCase() + trimmed.slice(1);
            };

            let text = rawText.replace(/\s+/g, ' ').trim();
            if (!text) return '';

            text = text
                .replace(/^(?:hey|hi|hello|y['’]?all|so|well|okay)\b[\s,]*/i, '')
                .replace(/\b(?:you know|i mean|basically|honestly|anyway|so yeah)\b/gi, '')
                .replace(/\s{2,}/g, ' ')
                .trim();

            text = text
                .replace(/\b(?:my\s+number\s+is|phone\s+is|call\s+(?:us|me)\s+at)\b[^.?!]*/gi, '')
                .replace(/\b(?:email\s+is|email\s+me\s+at|reach\s+me\s+at)\b[^.?!]*/gi, '')
                .replace(/\b(?:our\s+(?:tagline|motto|slogan)\s+is)\b[^.?!]*/gi, '')
                .replace(/\s{2,}/g, ' ')
                .trim();

            const years = extractedData.years;
            if (years) {
                text = text.replace(/\bi['’]?ve\s+been\s+doing\s+([a-z\s]+?)\s+for\s+(?:about\s+|over\s+)?\d+\s+years?\b/gi, `With over ${years} years of experience in $1`);
                text = text.replace(/\bwe\s+been\s+serving\b/gi, 'We have been proudly serving');
            }
            text = text
                .replace(/\bwe\s+do\b/gi, 'Our services include')
                .replace(/\bwe\s+offer\b/gi, 'Our services include')
                .replace(/\bi['’]?m\b/gi, 'I am')
                .replace(/\bive\b/gi, 'I have')
                .replace(/\s{2,}/g, ' ')
                .trim();

            text = text.replace(/\b(our\s+services\s+include|we\s+specialize\s+in|open\s+\w|located\s+at)\b/gi, '. $1');

            let sentences = text
                .split(/[.!?]+/)
                .map(s => s.trim())
                .filter(Boolean);

            const splitRunOn = (sentence) => {
                const words = sentence.split(/\s+/);
                if (words.length <= 30) return [sentence];
                const mid = Math.floor(words.length / 2);
                for (let i = mid; i < words.length; i++) {
                    if (/^(and|but|so)$/i.test(words[i])) {
                        const left = words.slice(0, i).join(' ').trim();
                        const right = words.slice(i + 1).join(' ').trim();
                        return [left, right].filter(Boolean);
                    }
                }
                return [sentence];
            };

            const expanded = [];
            for (const sentence of sentences) {
                expanded.push(...splitRunOn(sentence));
            }
            sentences = expanded.map(s => makeSentence(s)).filter(Boolean);

            const nouns = [];
            const nounCandidates = [extractedData.businessName, extractedData.personName, extractedData.location];
            for (const candidate of nounCandidates) {
                if (!candidate || typeof candidate !== 'string') continue;
                const clean = candidate.trim();
                if (!clean) continue;
                nouns.push({
                    pattern: new RegExp(`\\b${clean.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}\\b`, 'ig'),
                    value: clean
                });
            }

            let polished = sentences.join('. ').replace(/\s{2,}/g, ' ').trim();
            for (const noun of nouns) {
                polished = polished.replace(noun.pattern, noun.value);
            }

            if (polished && !/[.!?]$/.test(polished)) polished += '.';

            const maxChars = Number.isFinite(options.maxChars) ? options.maxChars : null;
            if (maxChars && polished.length > maxChars) {
                const clipped = polished.slice(0, maxChars).replace(/\s+\S*$/, '').trim();
                polished = clipped.replace(/[.,;:\-]+$/, '').trim() + '.';
            }

            return polished;
        }

        static extractBio(text, extractedData = {}) {
            // Try splitting on sentence-ending punctuation first
            let sentences = text.match(/[^.!?]+[.!?]+/g);

            // Fallback for run-on text with no periods: split on natural clause boundaries
            if (!sentences || sentences.length < 2) {
                sentences = text.split(/(?:\bwe\s+(?:do|offer|provide|specialize|have)\b|\bopen\b|\bphone\b|\bemail\b|\bour\s+(?:tagline|motto|hours)\b|\bmy\s+clients?\b|\bclients?\s+always\b)/i)
                    .map(s => s.trim())
                    .filter(s => s.length > 20);
                if (sentences.length === 0) {
                    // Last resort: just take the first 200 chars as short bio
                    const trimmed = text.trim();
                    if (trimmed.length > 30) {
                        const short = trimmed.substring(0, 200).replace(/\s+\S*$/, '').trim();
                        return {
                            short: IntentEngine.polishBio(short, extractedData, { maxChars: 220 }),
                            full: IntentEngine.polishBio(trimmed, extractedData)
                        };
                    }
                    return null;
                }
            }

            // Filter out sentences that look like contact info or short fragments
            const bioSentences = sentences.filter(s => {
                const t = s.trim();
                if (t.length < 20) return false;
                if (/\d{3}[-.\s]?\d{3}[-.\s]?\d{4}/.test(t)) return false;
                if (/@/.test(t)) return false;
                if (/^\d/.test(t.trim())) return false;
                return true;
            });
            if (bioSentences.length === 0) return null;
            const shortRaw = bioSentences.slice(0, 3).join('. ').trim().replace(/\.\s*\./g, '.');
            const fullRaw = bioSentences.join('. ').trim().replace(/\.\s*\./g, '.');
            return {
                short: IntentEngine.polishBio(shortRaw, extractedData, { maxChars: 220 }),
                full: IntentEngine.polishBio(fullRaw, extractedData)
            };
        }
    }

    // ============================================
    // RESPONSE BUILDER
    // ============================================

    class ResponseBuilder {
        static build(intent, parsed, memory) {
            const ack = ACK_PHRASES[memory.turnCount % ACK_PHRASES.length];
            const parts = [];

            // Handle skip/dismiss responses
            if (parsed._skipped) {
                const followUp = ResponseBuilder.getFollowUp(memory);
                return "No problem, skipping that." + (followUp ? ' ' + followUp : '');
            }

            switch (intent) {
                case 'GREETING':
                    if (memory.turnCount <= 1) return "Hi there! Tell me about your business and I'll build your website. You can type a description, paste a bio, or just list the basics like your name, location, and services.";
                    return "Hey again! What details would you like to add or change?";

                case 'QUESTION':
                    return ResponseBuilder.answerQuestion(parsed._rawInput, memory);

                case 'CORRECT_FIELD':
                    return ResponseBuilder.buildCorrectionResponse(parsed, memory, ack);

                case 'DUMP':
                    return ResponseBuilder.buildDumpResponse(parsed, memory);

                case 'ADD_SERVICE':
                case 'PROVIDE_INFO':
                default:
                    return ResponseBuilder.buildInfoResponse(parsed, memory, ack);
            }
        }

        // Helper to validate business name - reject generic single words and geographic terms
        static isValidBusinessName(name) {
            if (!name || typeof name !== 'string') return false;
            const trimmed = name.trim();
            if (trimmed.length < 2) return false;
            // Reject single generic words that aren't business names
            const genericWords = ['experienced', 'professional', 'expert', 'quality', 'service', 'best', 'top', 'great', 'good', 'excellent', 'premier', 'trusted', 'reliable', 'dedicated', 'committed', 'passionate', 'skilled', 'certified', 'licensed', 'insured', 'local', 'affordable', 'fast', 'quick', 'friendly', 'honest', 'fair', 'free', 'new', 'old', 'modern', 'traditional', 'custom', 'personalized', 'comprehensive', 'complete', 'full', 'partial', 'basic', 'advanced', 'simple', 'complex',
                // Geographic and directional terms that get falsely matched
                'side', 'area', 'county', 'city', 'state', 'region', 'metropolitan', 'metro', 'north', 'south', 'east', 'west', 'river', 'office', 'offices', 'location', 'locations'];
            const lowerTrimmed = trimmed.toLowerCase();
            if (genericWords.includes(lowerTrimmed)) return false;
            // Single word that doesn't look like a business name (no suffix like LLC, Inc, etc.)
            const words = trimmed.split(/\s+/);
            if (words.length === 1 && !/^[A-Z]/.test(trimmed)) return false;
            return true;
        }

        static buildInfoResponse(parsed, memory, ack) {
            const parts = [];
            const filled = [];

            // FIX 2: Validate business name before displaying
            const bizName = parsed['meta.business_name'];
            if (bizName && ResponseBuilder.isValidBusinessName(bizName)) {
                filled.push(`business name to **"${bizName}"**`);
            } else if (bizName) {
                delete parsed['meta.business_name'];
            }
            if (parsed['about.name']) filled.push(`your name to **"${parsed['about.name']}"**`);
            if (parsed['about.title']) filled.push(`title to **"${parsed['about.title']}"**`);
            if (parsed['contact.phone']) filled.push(`phone to **${parsed['contact.phone']}**`);
            if (parsed['contact.email']) filled.push(`email to **${parsed['contact.email']}**`);
            if (parsed['contact.address.line1']) filled.push(`address to **${parsed['contact.address.line1']}**`);
            if (parsed['contact.address.line2']) filled.push(`location to **${parsed['contact.address.line2']}**`);
            if (parsed['contact.hours']) filled.push(`hours to **${parsed['contact.hours']}**`);
            if (parsed['hero.tagline']) filled.push(`tagline to **"${parsed['hero.tagline']}"**`);
            if (parsed['about.bio']) filled.push(`bio section`);
            if (parsed['stats.cases_won']) filled.push(`cases/clients to **${parsed['stats.cases_won']}**`);
            if (parsed['stats.success_rate']) filled.push(`success rate to **${parsed['stats.success_rate']}%**`);
            if (parsed._industry) filled.push(`industry to **${ResponseBuilder.formatIndustry(parsed._industry)}** (applied colors, services & templates)`);

            if (filled.length > 0) {
                parts.push(`${ack} ${filled.join(', ')}.`);
            }

            if (parsed._specialties && parsed._specialties.length > 0) {
                parts.push(`I noticed you specialize in: ${parsed._specialties.join(', ')}.`);
            }

            if (parts.length === 0) {
                parts.push("I captured your input but couldn't extract specific fields from it.");
            }

            const followUp = ResponseBuilder.getFollowUp(memory);
            if (followUp) parts.push('\n' + followUp);
            return parts.join(' ');
        }

        static buildDumpResponse(parsed, memory) {
            const items = [];
            
            // Business Name
            const bizName = parsed['meta.business_name'];
            if (bizName && ResponseBuilder.isValidBusinessName(bizName)) {
                items.push(`**Business:** ${bizName}`);
            } else if (bizName) {
                items.push(`**Business:** ${bizName} _(please verify)_`);
            }
            if (parsed['about.name']) items.push(`**Name:** ${parsed['about.name']}`);
            if (parsed['about.title']) items.push(`**Title:** ${parsed['about.title']}`);
            if (parsed._industry) items.push(`**Industry:** ${ResponseBuilder.formatIndustryDisplay(parsed._industry)} (colors, services & templates applied)`);
            if (parsed['contact.phone']) items.push(`**Phone:** ${parsed['contact.phone']}`);
            if (parsed['contact.email']) items.push(`**Email:** ${parsed['contact.email']}`);
            if (parsed['contact.address.line1']) items.push(`**Address:** ${parsed['contact.address.line1']}`);
            if (parsed['contact.address.line2']) items.push(`**Location:** ${parsed['contact.address.line2']}`);
            if (parsed['contact.hours']) items.push(`**Hours:** ${parsed['contact.hours']}`);

            // Bio preview
            if (parsed['about.bio']) {
                const bioText = typeof parsed['about.bio'] === 'string' ? parsed['about.bio'] : '';
                const preview = bioText.length > 120 ? bioText.substring(0, 120) + '…' : bioText;
                items.push(`**Bio:** ${preview || '(extracted)'}`);
            }

            // Stats
            if (parsed['stats.years_experience']) items.push(`**Years Experience:** ${parsed['stats.years_experience']}+`);
            if (parsed['stats.cases_won']) items.push(`**Cases/Clients:** ${parsed['stats.cases_won']}+`);
            if (parsed['stats.success_rate']) items.push(`**Success Rate:** ${parsed['stats.success_rate']}%`);

            // Services
            if (parsed._services?.length) {
                items.push(`**Services:** ${parsed._services.map(s => s.title).join(', ')}`);
            }
            if (parsed._specialties?.length) items.push(`**Specialties:** ${parsed._specialties.join(', ')}`);

            // Credentials
            if (parsed._heroCredentials?.length) {
                items.push(`**Credentials:** ${parsed._heroCredentials.map(c => c.text).join(', ')}`);
            }

            // Testimonials
            if (parsed._testimonials?.length) {
                items.push(`**Testimonials:** ${parsed._testimonials.length} generated`);
            }

            // Page title
            if (parsed['meta.page_title']) items.push(`**Page Title:** ${parsed['meta.page_title']}`);

            // Contact heading
            if (parsed['contact.heading']) items.push(`**Contact Heading:** ${parsed['contact.heading']}`);

            // CTA
            if (parsed['hero.cta_primary_text']) items.push(`**CTA Button:** ${parsed['hero.cta_primary_text']}`);

            let msg = "Got it — I pulled everything I could from that.";
            if (items.length > 0) msg += "\n\nHere's what I filled in:\n" + items.join('\n');
            const followUp = ResponseBuilder.getFollowUp(memory);
            if (followUp) msg += '\n\n' + followUp;
            return msg;
        }

        static buildCorrectionResponse(parsed, memory, ack) {
            const changes = [];
            for (const [key, val] of Object.entries(parsed)) {
                if (key.startsWith('_')) continue;
                const label = FIELD_MAP[key]?.label || key;
                changes.push(`**${label}** to "${val}"`);
            }
            if (changes.length === 0) return "I didn't catch what you wanted to change. Could you say something like \"Change my phone to 555-123-4567\"?";
            return `Updated! I changed ${changes.join(' and ')}.`;
        }

        static answerQuestion(rawInput, memory) {
            const lower = rawInput.toLowerCase();
            for (const [trigger, answer] of Object.entries(FAQ_MAP)) {
                if (lower.includes(trigger)) return answer;
            }
            const followUp = ResponseBuilder.getFollowUp(memory);
            return "I'm not sure about that — I'm best at filling in your website template fields." + (followUp ? ' ' + followUp : '');
        }

        static getFollowUp(memory) {
            for (const field of QUESTION_PRIORITY) {
                if (memory.filledFields[field] || memory.skippedFields[field]) continue;
                // Auto-skip if asked 2+ times without getting filled
                const timesAsked = memory.askCount[field] || 0;
                if (timesAsked >= 2) {
                    memory.skippedFields[field] = true;
                    continue;
                }
                const variants = QUESTION_VARIANTS[field];
                if (!variants) continue;
                memory.lastAskedField = field;
                memory.askCount[field] = timesAsked + 1;
                return variants[memory.turnCount % variants.length];
            }
            memory.lastAskedField = null;
            return "Looks like we've covered the basics! Feel free to add or change anything.";
        }

        static formatIndustry(industry) {
            return industry.split('-').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ');
        }

        static formatIndustryDisplay(industry) {
            // More descriptive display names for industries
            const displayNames = {
                'lawyers': 'Law Firm',
                'criminal-defense': 'Criminal Defense',
                'entertainment-law': 'Entertainment Law',
                'beauty': 'Beauty & Wellness',
                'hvac': 'HVAC Services',
                'healthcare': 'Healthcare',
                'real-estate': 'Real Estate',
                'restaurant': 'Restaurant'
            };
            return displayNames[industry] || ResponseBuilder.formatIndustry(industry);
        }
    }

    // ============================================
    // HEADLINE PERSONALIZATION
    // ============================================

    function buildPersonalizedHeadline(memory) {
        const f = memory.filledFields;
        const name = f['about.name'];
        const title = f['about.title'];
        const location = f['contact.address.line2'];
        const years = memory.yearsExperience;
        const industry = memory.industry;

        if (name && title && location) {
            const preset = INDUSTRY_PRESETS[industry];
            const tagPhrase = preset ? preset.headline.split('—').pop()?.trim() || '' : '';
            return `${title} Serving ${location}${tagPhrase ? ' — ' + tagPhrase : ''}`;
        }
        if (name && years) {
            const indLabel = industry ? ResponseBuilder.formatIndustry(industry) : 'Professional';
            return `${years}+ Years of ${indLabel} Excellence`;
        }
        return null;
    }

    // ============================================
    // DELAY HELPER
    // ============================================

    const delay = (ms) => new Promise(resolve => setTimeout(resolve, ms));

    // ============================================
    // INJECT CSS FOR FIELD ANIMATION
    // ============================================

    function injectFillCSS() {
        if (document.getElementById('kf-fill-css')) return;
        const style = document.createElement('style');
        style.id = 'kf-fill-css';
        style.textContent = `.field-filling { animation: kf-fill-flash 0.6s ease; } @keyframes kf-fill-flash { 0% { background-color: #fef08a; box-shadow: 0 0 0 2px #facc15; } 100% { background-color: transparent; box-shadow: none; } }`;
        document.head.appendChild(style);
    }

    // ============================================
    // AI ASSISTANT CLASS
    // ============================================

    class MakeItForMe {
        constructor(options = {}) {
            this.targetForm = options.form || document.getElementById('template-editor-form');
            this.chatContainer = options.chatContainer || document.getElementById('ai-chat-container');
            this.inputField = options.inputField || document.getElementById('ai-input');
            this.sendButton = options.sendButton || document.getElementById('ai-send-btn');
            
            this.conversationHistory = [];
            this.extractedData = {};

            this.memory = {
                filledFields: {},
                skippedFields: {},
                askCount: {},
                turnCount: 0,
                lastIntent: null,
                lastAskedField: null,
                pendingFields: Object.keys(FIELD_MAP),
                industry: null,
                yearsExperience: null
            };

            this.init();
        }

        init() {
            injectFillCSS();
            this._rebindListeners();

            // Add welcome message
            this.addMessage('assistant', "Hi! I'm your AI website assistant. Tell me about your business and I'll fill in your template automatically.\n\nYou can type a quick summary, paste your LinkedIn bio, or just list the basics — I'll figure it out.", true);
        }

        _rebindListeners() {
            // Remove previous listeners using stored references (prevents duplicates)
            if (this._boundSendClick) {
                this.sendButton?.removeEventListener('click', this._boundSendClick);
            }
            if (this._boundKeypress) {
                this.inputField?.removeEventListener('keypress', this._boundKeypress);
            }

            // Create and store new bound references
            this._boundSendClick = () => this.processInput();
            this._boundKeypress = (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    this.processInput();
                }
            };

            // Attach to current DOM elements
            this.sendButton?.addEventListener('click', this._boundSendClick);
            this.inputField?.addEventListener('keypress', this._boundKeypress);
        }

        async processInput() {
            const input = this.inputField?.value.trim();
            if (!input) return;

            this.addMessage('user', input);
            this.inputField.value = '';
            this.memory.turnCount++;

            const tokens = IntentEngine.tokenize(input);
            const intent = IntentEngine.classifyIntent(input, tokens);
            this.memory.lastIntent = intent;

            // Extract entities
            const extracted = IntentEngine.extractAll(input);
            const parsed = this.mapExtractedToFields(extracted, intent);
            parsed._rawInput = input;
            parsed._industry = extracted.industry;
            parsed._specialties = extracted.specialties;
            parsed._credentials = extracted.credentials;
            if (extracted.heroCredentials?.length) parsed._heroCredentials = extracted.heroCredentials;
            if (extracted.testimonials?.length) parsed._testimonials = extracted.testimonials;
            if (extracted.services?.length && !parsed._services) parsed._services = extracted.services;

            // Skip/dismiss detection
            const SKIP_PHRASES = /^(none|skip|n\/a|na|no|nope|next|pass|nothing|don'?t have|not sure|idk|i don'?t know|-|—)$/i;
            const isSkip = SKIP_PHRASES.test(input.trim());

            // Context-aware follow-up: if short reply and nothing extracted, assign to lastAskedField
            const fieldKeys = Object.keys(parsed).filter(k => !k.startsWith('_'));
            const hasExtractedFields = fieldKeys.some(k => parsed[k]);

            if (isSkip && this.memory.lastAskedField) {
                // Mark as skipped — don't assign garbage to the field
                this.memory.skippedFields[this.memory.lastAskedField] = true;
                parsed._skipped = true;
            } else if (!hasExtractedFields && this.memory.lastAskedField && tokens.length <= 15 && intent === 'PROVIDE_INFO') {
                const field = this.memory.lastAskedField;
                parsed[field] = input.trim();
            }

            // Merge into memory (respect CORRECT_FIELD override)
            const isCorrection = intent === 'CORRECT_FIELD';
            const fieldsToApply = {};
            for (const [key, val] of Object.entries(parsed)) {
                if (key.startsWith('_')) continue;
                if (!val && val !== 0) continue;
                if (!isCorrection && this.memory.filledFields[key]) continue; // Don't overwrite unless correcting
                this.memory.filledFields[key] = val;
                fieldsToApply[key] = val;
                this.extractedData[key] = val;
            }

            // Lock industry
            if (extracted.industry && !this.memory.industry) {
                this.memory.industry = extracted.industry;
            }
            if (extracted.years) this.memory.yearsExperience = extracted.years;

            // Update pending fields (respect both filled and skipped)
            this.memory.pendingFields = Object.keys(FIELD_MAP).filter(k => !this.memory.filledFields[k] && !this.memory.skippedFields[k]);

            // Personalize headline
            if (!isCorrection) {
                const headline = buildPersonalizedHeadline(this.memory);
                if (headline && !this.memory.filledFields['hero.headline']) {
                    fieldsToApply['hero.headline'] = headline;
                    this.memory.filledFields['hero.headline'] = headline;
                    this.extractedData['hero.headline'] = headline;
                }
            }

            // Forward underscore array fields so unpackArrayFields() can expand them
            const arrayKeys = ['_services', '_testimonials', '_heroCredentials', '_aboutCredentials', '_aboutBadges', '_credentials', '_testimonials_section_title'];
            for (const ak of arrayKeys) {
                if (parsed[ak]) {
                    fieldsToApply[ak] = parsed[ak];
                    this.extractedData[ak] = parsed[ak];
                }
            }

            // Apply to form with animation
            await this.applyToFormAnimated(fieldsToApply);

            // Generate response
            const response = ResponseBuilder.build(intent, parsed, this.memory);
            this.addMessage('assistant', response);
        }

        mapExtractedToFields(ex, intent) {
            const data = {};

            // --- Core fields ---
            if (ex.businessName) data['meta.business_name'] = ex.businessName;
            if (ex.phone) data['contact.phone'] = ex.phone;
            if (ex.email) { data['contact.email'] = ex.email; data['hero.email'] = ex.email; }
            if (ex.address) data['contact.address.line1'] = ex.address;
            if (ex.location) data['contact.address.line2'] = ex.location;
            if (ex.hours) data['contact.hours'] = ex.hours;
            if (ex.tagline) { data['hero.tagline'] = ex.tagline; data['meta.tagline'] = ex.tagline; }
            if (ex.title) data['about.title'] = ex.title;
            if (ex.personName) { data['about.name'] = ex.personName; }
            else if (ex.title && ex.businessName) { data['about.name'] = ex.businessName; }

            // --- Bio (short + full) ---
            if (ex.bio) {
                data['about.bio'] = ex.bio.short || ex.bio;
                data['about.bio_full'] = ex.bio.full || ex.bio;
            }

            // --- Stats ---
            if (ex.years) data['stats.years_experience'] = ex.years;
            if (ex.stats) {
                if (ex.stats.cases_won) data['stats.cases_won'] = ex.stats.cases_won;
                if (ex.stats.success_rate) data['stats.success_rate'] = ex.stats.success_rate;
            }

            // --- Industry preset application ---
            if (ex.industry) {
                const preset = INDUSTRY_PRESETS[ex.industry];
                if (preset) {
                    if (!this.memory.filledFields['hero.headline']) data['hero.headline'] = preset.headline;
                    if (!this.memory.filledFields['hero.subheadline']) data['hero.subheadline'] = preset.subheadline;
                    data._services = preset.services;
                    if (preset.credentials) data._credentials = preset.credentials;
                }
                const colors = COLOR_SCHEMES[ex.industry];
                if (colors) {
                    if (!this.memory.filledFields['branding.primary_color']) data['branding.primary_color'] = colors.primary;
                    if (!this.memory.filledFields['branding.secondary_color']) data['branding.secondary_color'] = colors.secondary;
                    if (colors.accent && !this.memory.filledFields['branding.accent_color']) data['branding.accent_color'] = colors.accent;
                }

                // Nav icon
                const navIcon = IntentEngine.NAV_ICONS[ex.industry];
                if (navIcon && !this.memory.filledFields['branding.nav_icon']) data['branding.nav_icon'] = navIcon;

                // CTA primary text
                const ctaText = IntentEngine.CTA_PRIMARY_TEXT[ex.industry] || 'Get in Touch';
                if (!this.memory.filledFields['hero.cta_primary_text']) data['hero.cta_primary_text'] = ctaText;

                // Contact heading + subheading
                const contactH = IntentEngine.CONTACT_HEADINGS[ex.industry];
                if (contactH && !this.memory.filledFields['contact.heading']) data['contact.heading'] = contactH;
                const contactSub = IntentEngine.CONTACT_SUBHEADINGS[ex.industry];
                if (contactSub && !this.memory.filledFields['contact.subheading']) data['contact.subheading'] = contactSub;

                // Services section title + description
                const secTitle = IntentEngine.SECTION_TITLES[ex.industry];
                if (secTitle && !this.memory.filledFields['services.section_title']) data['services.section_title'] = secTitle;
                const secDesc = IntentEngine.SERVICE_SECTION_DESCRIPTIONS[ex.industry];
                if (secDesc && !this.memory.filledFields['services.section_description']) data['services.section_description'] = secDesc;

                // Hero section title + description
                const heroSecTitle = IntentEngine.HERO_SECTION_TITLES[ex.industry];
                if (heroSecTitle && !this.memory.filledFields['hero.section_title']) data['hero.section_title'] = heroSecTitle;
                const heroSecDesc = IntentEngine.HERO_SECTION_DESCRIPTIONS[ex.industry];
                if (heroSecDesc && !this.memory.filledFields['hero.section_description']) data['hero.section_description'] = heroSecDesc;


                // Testimonials section title
                const testTitle = IntentEngine.TESTIMONIAL_SECTION_TITLES[ex.industry];
                if (testTitle) data._testimonials_section_title = testTitle;
            }

            // --- Enriched page title ---
            if (ex.businessName) {
                data['meta.page_title'] = IntentEngine.buildPageTitle(ex.businessName, ex.industry, ex.location);
            }

            // --- Extracted services override preset services ---
            if (ex.services && ex.services.length > 0) {
                data._services = ex.services;
            }

            if (ex.bio && !this.memory.filledFields['hero.subheadline'] && !data['hero.subheadline']) {
                const polishedSubheadline = IntentEngine.polishBio(ex.bio.short || ex.bio.full || '', {
                    businessName: ex.businessName,
                    personName: ex.personName,
                    location: ex.location,
                    years: ex.years,
                    industry: ex.industry
                }, { maxChars: 150 });
                if (polishedSubheadline) data['hero.subheadline'] = polishedSubheadline;
            }

            // --- Credentials ---
            if (ex.heroCredentials && ex.heroCredentials.length > 0) {
                data._heroCredentials = ex.heroCredentials;
            }
            if (ex.aboutCredentials) {
                if (ex.aboutCredentials.credentials.length > 0) data._aboutCredentials = ex.aboutCredentials.credentials;
                if (ex.aboutCredentials.badges.length > 0) data._aboutBadges = ex.aboutCredentials.badges;
            }

            // --- Testimonials ---
            if (ex.testimonials && ex.testimonials.length > 0) {
                data._testimonials = ex.testimonials;
            }

            // --- Update credential years ---
            if (ex.years && data._credentials) {
                data._credentials = data._credentials.map(c =>
                    c.text.includes('Years') ? { ...c, text: `${ex.years}+ Years Experience` } : c
                );
            }

            return data;
        }

        unpackArrayFields(data) {
            const flat = {};

            // Services
            if (data._services?.length) {
                data._services.slice(0, 6).forEach((s, i) => {
                    if (s.icon)        flat[`services.items.${i}.icon`]        = s.icon;
                    if (s.title)       flat[`services.items.${i}.title`]       = s.title;
                    if (s.description) flat[`services.items.${i}.description`] = s.description;
                    if (s.features)    flat[`services.items.${i}.features`]    =
                        Array.isArray(s.features) ? s.features.join(', ') : s.features;
                });
            }

            // Testimonials
            if (data._testimonials?.length) {
                data._testimonials.slice(0, 3).forEach((t, i) => {
                    if (t.name)   flat[`testimonials.items.${i}.name`]   = t.name;
                    if (t.text)   flat[`testimonials.items.${i}.text`]   = t.text;
                    if (t.rating) flat[`testimonials.items.${i}.rating`] = t.rating;
                });
            }

            // Hero credentials (prefer _heroCredentials, fall back to _credentials from industry preset)
            const heroCreds = data._heroCredentials?.length ? data._heroCredentials : data._credentials;
            if (heroCreds?.length) {
                heroCreds.slice(0, 3).forEach((c, i) => {
                    if (c.icon) flat[`hero.credentials.${i}.icon`] = c.icon;
                    if (c.text) flat[`hero.credentials.${i}.text`] = c.text;
                });
            }

            // About credentials
            if (data._aboutCredentials?.length) {
                data._aboutCredentials.slice(0, 3).forEach((c, i) => {
                    if (c.icon)     flat[`about.credentials.${i}.icon`]     = c.icon;
                    if (c.title)    flat[`about.credentials.${i}.title`]    = c.title;
                    if (c.subtitle) flat[`about.credentials.${i}.subtitle`] = c.subtitle;
                });
            }

            // About badges — admin.js renders as a single comma-separated input
            if (data._aboutBadges?.length) {
                flat['about.badges'] = data._aboutBadges.join(', ');
            }

            // Stats — admin.js uses stats.items.N.number / stats.items.N.label
            const statsMap = [
                { key: 'stats.cases_won',        number: data['stats.cases_won'],        label: 'Cases Won' },
                { key: 'stats.years_experience', number: data['stats.years_experience'], label: 'Years Experience' },
                { key: 'stats.success_rate',     number: data['stats.success_rate'],     label: 'Success Rate' },
            ];
            let statIdx = 0;
            for (const s of statsMap) {
                if (s.number || s.number === 0) {
                    flat[`stats.items.${statIdx}.number`] = String(s.number) + (s.key === 'stats.success_rate' ? '%' : '+');
                    flat[`stats.items.${statIdx}.label`]  = s.label;
                    statIdx++;
                }
            }

            // Testimonials section title
            if (data._testimonials_section_title) {
                flat['testimonials.section_title'] = data._testimonials_section_title;
            }

            return flat;
        }

        async applyToFormAnimated(data) {
            // If targetForm is no longer in the document (page was re-rendered), find the new one
            if (this.targetForm && !document.contains(this.targetForm)) {
                this.targetForm =
                    document.getElementById('va-edit-tpl-form') ||
                    document.getElementById('va-edit-prospect-form') ||
                    document.getElementById('va-create-tpl-form') ||
                    document.getElementById('template-editor-form') ||
                    null;
            }
            if (!this.targetForm && !document.querySelector('.pf')) return;

            // Unpack array fields into flat data-path keys before the underscore filter
            const unpacked = this.unpackArrayFields(data);
            const merged = { ...data, ...unpacked };

            // Sort: text fields first, colors last
            const entries = Object.entries(merged)
                .filter(([k]) => !k.startsWith('_'))
                .sort(([a], [b]) => {
                    const aColor = a.includes('color') ? 1 : 0;
                    const bColor = b.includes('color') ? 1 : 0;
                    return aColor - bColor;
                });

            const statusEl = document.getElementById('ai-fill-status');

            for (const [key, value] of entries) {
                if (!value && value !== 0) continue;
                const label = FIELD_MAP[key]?.label || key;
                if (statusEl) statusEl.textContent = `Filling: ${label}...`;

                // Try multiple selector strategies to find the input
                let input = null;
                // 1. [name=...] on the target form
                if (this.targetForm) input = this.targetForm.querySelector(`[name="${key}"]`);
                // 2. [data-path=...] on the target form (user.js / va.js use data-path with .pf class)
                if (!input && this.targetForm) input = this.targetForm.querySelector(`[data-path="${key}"]`);
                // 3. [data-path=...] anywhere in the document
                if (!input) input = document.querySelector(`[data-path="${key}"]`);
                // 4. [name=...] anywhere in the document
                if (!input) input = document.querySelector(`[name="${key}"]`);
                if (!input) continue;

                if (input.type === 'checkbox') {
                    input.checked = !!value;
                } else if (input.type === 'color') {
                    input.value = value;
                    // Also update hex text input (sibling or data-path variant)
                    const hexInput = input.nextElementSibling || document.querySelector(`[data-path="${key}-hex"]`);
                    if (hexInput && hexInput.tagName === 'INPUT' && hexInput.type === 'text') hexInput.value = value;
                } else {
                    input.value = value;
                }

                // Flash animation
                const parent = input.closest('.form-group') || input.closest('div') || input;
                parent.classList.add('field-filling');
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new Event('change', { bubbles: true }));
                setTimeout(() => parent.classList.remove('field-filling'), 600);

                await delay(120);
            }

            if (statusEl) statusEl.textContent = '';
            if (entries.length > 0 && window.KFDigitals?.Toast) {
                window.KFDigitals.Toast.success('Website updated!');
            }
        }

        addMessage(role, content, isWelcome = false) {
            if (!this.chatContainer) return;

            const messageDiv = document.createElement('div');

            if (role === 'assistant') {
                messageDiv.className = 'flex gap-3';
                if (isWelcome) {
                    // Welcome message with two-part styling (main + hint)
                    const parts = content.split('\n\n');
                    const mainText = parts[0] || '';
                    const hintText = parts[1] || '';
                    messageDiv.innerHTML = `
                        <div class="w-8 h-8 rounded-full bg-purple-500/20 flex items-center justify-center shrink-0">
                            <i class="fas fa-robot text-purple-400 text-sm"></i>
                        </div>
                        <div class="flex-1 p-4 rounded-xl bg-white/5">
                            <p class="text-sm text-gray-300">${this.formatMarkdown(mainText)}</p>
                            ${hintText ? `<p class="text-xs text-gray-500 mt-2">${this.formatMarkdown(hintText)}</p>` : ''}
                        </div>`;
                } else {
                    messageDiv.innerHTML = `
                        <div class="w-8 h-8 rounded-full bg-purple-500/20 flex items-center justify-center shrink-0">
                            <i class="fas fa-robot text-purple-400 text-sm"></i>
                        </div>
                        <div class="flex-1 p-4 rounded-xl bg-white/5">
                            <div class="text-sm text-gray-300">${this.formatMarkdown(content)}</div>
                        </div>`;
                }
            } else {
                messageDiv.className = 'flex gap-3 justify-end';
                messageDiv.innerHTML = `
                    <div class="p-4 rounded-xl bg-brand-500/20 max-w-[80%]">
                        <p class="text-sm text-white">${this.formatMarkdown(content)}</p>
                    </div>
                    <div class="w-8 h-8 rounded-full gradient-accent flex items-center justify-center shrink-0">
                        <i class="fas fa-user text-white text-sm"></i>
                    </div>`;
            }

            this.chatContainer.appendChild(messageDiv);
            this.chatContainer.scrollTop = this.chatContainer.scrollHeight;

            this.conversationHistory.push({ role, content });
        }

        formatMarkdown(text) {
            return text
                .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
                .replace(/\n/g, '<br>');
        }

        clear() {
            this.conversationHistory = [];
            this.extractedData = {};
            this.memory = {
                filledFields: {},
                skippedFields: {},
                askCount: {},
                turnCount: 0,
                lastIntent: null,
                lastAskedField: null,
                pendingFields: Object.keys(FIELD_MAP),
                industry: null,
                yearsExperience: null
            };
            if (this.chatContainer) {
                this.chatContainer.innerHTML = '';
            }
            this.addMessage('assistant', 'Conversation cleared. Tell me about your business to get started!');
        }

        getData() {
            return this.extractedData;
        }
    }

    // ============================================
    // QUICK FILL BUTTONS
    // ============================================

    const QuickFill = {
        init() {
            document.querySelectorAll('[data-quick-fill]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const industry = btn.dataset.quickFill;
                    this.applyIndustryPreset(industry);
                });
            });
        },

        applyIndustryPreset(industry) {
            const preset = INDUSTRY_PRESETS[industry];
            const colors = COLOR_SCHEMES[industry];
            
            if (!preset) {
                KFDigitals.Toast.error('Industry preset not found');
                return;
            }

            const form = document.getElementById('template-editor-form');
            if (!form) return;

            // Apply colors
            if (colors) {
                const primaryInput = form.querySelector('[name="branding.primary_color"]');
                const secondaryInput = form.querySelector('[name="branding.secondary_color"]');
                
                if (primaryInput) {
                    primaryInput.value = colors.primary;
                    primaryInput.dispatchEvent(new Event('input', { bubbles: true }));
                }
                if (secondaryInput) {
                    secondaryInput.value = colors.secondary;
                    secondaryInput.dispatchEvent(new Event('input', { bubbles: true }));
                }
            }

            // Apply headline
            const headlineInput = form.querySelector('[name="hero.headline"]');
            if (headlineInput && preset.headline) {
                headlineInput.value = preset.headline;
                headlineInput.dispatchEvent(new Event('input', { bubbles: true }));
            }

            // Apply subheadline
            const subheadlineInput = form.querySelector('[name="hero.subheadline"]');
            if (subheadlineInput && preset.subheadline) {
                subheadlineInput.value = preset.subheadline;
                subheadlineInput.dispatchEvent(new Event('input', { bubbles: true }));
            }

            KFDigitals.Toast.success(`Applied ${industry} preset`);
        }
    };

    // ============================================
    // EXPOSE GLOBAL API
    // ============================================

    window.MakeItForMe = MakeItForMe;
    window.IntentEngine = IntentEngine;
    window.QuickFill = QuickFill;
    window.INDUSTRY_PRESETS = INDUSTRY_PRESETS;
    window.COLOR_SCHEMES = COLOR_SCHEMES;

    // Auto-initialize QuickFill
    document.addEventListener('DOMContentLoaded', () => {
        QuickFill.init();
    });

})();
