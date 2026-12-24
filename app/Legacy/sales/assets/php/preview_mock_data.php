<?php
/**
 * Industry-aware mock blog posts / shop products for template previews.
 * Extracted from pages/preview.php so FunnelController::renderTemplate()
 * can inject the same demo content into BLOG_DATA / SHOP_DATA.
 */

/**
 * Generate industry-aware mock blog posts for preview
 */
function preview_mock_blog_posts($industry) {
    $baseDate = date('Y-m-d', strtotime('-30 days'));

    switch ($industry) {
        case 'lawyers':
        case 'lawyers-prestige':
            return [
                [
                    'id' => 1,
                    'title' => '5 Essential Estate Planning Tips for High-Net-Worth Individuals',
                    'excerpt' => 'Protect your legacy with these five critical estate planning strategies that every affluent family should consider.',
                    'featured_image' => 'https://images.unsplash.com/photo-1505664194779-8beaceb93744?w=800&h=400&fit=crop',
                    'category_name' => 'Estate Planning',
                    'published_at' => $baseDate,
                    'content' => "Estate planning is crucial for high-net-worth individuals. Here are five essential tips:\n\n1. Establish a comprehensive trust structure\n2. Consider generation-skipping transfers\n3. Implement tax-efficient charitable giving\n4. Review beneficiary designations annually\n5. Plan for business succession"
                ],
                [
                    'id' => 2,
                    'title' => 'Navigating Complex Business Disputes: A Strategic Approach',
                    'excerpt' => 'When business conflicts arise, having the right legal strategy can make the difference between resolution and disaster.',
                    'featured_image' => 'https://images.unsplash.com/photo-1454165804609-c3a7660588cf?w=800&h=400&fit=crop',
                    'category_name' => 'Business Law',
                    'published_at' => date('Y-m-d', strtotime('-15 days')),
                    'content' => "Business disputes require strategic legal approaches. Key considerations include:\n\n- Early assessment of legal positions\n- Alternative dispute resolution methods\n- Documentation preservation\n- Risk analysis of litigation vs settlement"
                ],
                [
                    'id' => 3,
                    'title' => 'What to Do Immediately After an Accident: Your Legal Rights',
                    'excerpt' => 'The steps you take in the first hours after an accident can significantly impact your legal case and compensation.',
                    'featured_image' => 'https://images.unsplash.com/photo-1505664194779-8beaceb93744?w=800&h=400&fit=crop',
                    'category_name' => 'Personal Injury',
                    'published_at' => date('Y-m-d', strtotime('-5 days')),
                    'content' => "After an accident, protect your rights by:\n\n1. Seek immediate medical attention\n2. Document the scene thoroughly\n3. Gather witness information\n4. Avoid admitting fault\n5. Contact legal counsel promptly"
                ]
            ];
        case 'autoshop':
            return [
                [
                    'id' => 1,
                    'title' => '5 Signs Your Brakes Need Immediate Service',
                    'excerpt' => 'Don\'t ignore these warning signs that indicate your brake system needs professional attention.',
                    'featured_image' => 'https://images.unsplash.com/photo-1619641493095-686431595ba2?w=800&h=400&fit=crop',
                    'category_name' => 'Brake Service',
                    'published_at' => $baseDate,
                    'content' => "Watch for these brake warning signs:\n\n1. Squealing or grinding noises\n2. Soft or spongy brake pedal\n3. Vehicle pulling to one side\n4. Brake warning light illumination\n5. Increased stopping distances"
                ],
                [
                    'id' => 2,
                    'title' => 'Complete Guide to Oil Change Intervals',
                    'excerpt' => 'Modern cars have different oil change needs. Learn what\'s right for your vehicle.',
                    'featured_image' => 'https://images.unsplash.com/photo-1555354291-1b090529d6a5?w=800&h=400&fit=crop',
                    'category_name' => 'Maintenance',
                    'published_at' => date('Y-m-d', strtotime('-15 days')),
                    'content' => "Oil change intervals vary by:\n\n- Vehicle make and model\n- Driving conditions\n- Oil type used\n- Manufacturer recommendations\n- Climate factors"
                ],
                [
                    'id' => 3,
                    'title' => 'Winter Tire Preparation Checklist',
                    'excerpt' => 'Get your vehicle ready for winter driving with this comprehensive tire preparation guide.',
                    'featured_image' => 'https://images.unsplash.com/photo-1605559424843-9e4c228bf1c2?w=800&h=400&fit=crop',
                    'category_name' => 'Seasonal Care',
                    'published_at' => date('Y-m-d', strtotime('-5 days')),
                    'content' => "Winter tire preparation includes:\n\n1. Check tread depth\n2. Inspect for damage\n3. Verify proper inflation\n4. Consider snow tires\n5. Rotate if needed"
                ]
            ];
        case 'hvac':
            return [
                [
                    'id' => 1,
                    'title' => 'When Is It Time to Replace Your AC Unit?',
                    'excerpt' => 'Learn the key indicators that suggest it\'s more cost-effective to replace rather than repair your air conditioning.',
                    'featured_image' => 'https://images.unsplash.com/photo-1534972195531-d754b4b694f0?w=800&h=400&fit=crop',
                    'category_name' => 'AC Replacement',
                    'published_at' => $baseDate,
                    'content' => "Consider AC replacement when:\n\n- Unit is over 10-15 years old\n- Repair costs exceed 50% of replacement\n- Energy bills are increasing\n- Frequent breakdowns occur\n- R-22 refrigerant issues"
                ],
                [
                    'id' => 2,
                    'title' => '10 Ways to Lower Your Energy Bills This Summer',
                    'excerpt' => 'Simple strategies to reduce cooling costs while maintaining comfort in your home.',
                    'featured_image' => 'https://images.unsplash.com/photo-1580041065799-38b98d8d76ce?w=800&h=400&fit=crop',
                    'category_name' => 'Energy Efficiency',
                    'published_at' => date('Y-m-d', strtotime('-15 days')),
                    'content' => "Lower energy bills by:\n\n1. Setting thermostat wisely\n2. Using ceiling fans\n3. Sealing air leaks\n4. Adding insulation\n5. Maintaining HVAC equipment"
                ],
                [
                    'id' => 3,
                    'title' => 'Common AC Problems and Quick Fixes',
                    'excerpt' => 'Troubleshoot the most frequent air conditioning issues before calling for professional service.',
                    'featured_image' => 'https://images.unsplash.com/photo-1584303291485-f48ad5304189?w=800&h=400&fit=crop',
                    'category_name' => 'Troubleshooting',
                    'published_at' => date('Y-m-d', strtotime('-5 days')),
                    'content' => "Common AC issues include:\n\n- Dirty filters\n- Thermostat problems\n- Refrigerant leaks\n- Frozen coils\n- Fan motor issues"
                ]
            ];
        case 'ecommerce':
            return [
                [
                    'id' => 1,
                    'title' => 'Our Top Selling Products This Month',
                    'excerpt' => 'Discover what customers are loving most in our store this month.',
                    'featured_image' => 'https://images.unsplash.com/photo-1607082348824-0a96f2a4b9da?w=800&h=400&fit=crop',
                    'category_name' => 'Featured',
                    'published_at' => $baseDate,
                    'content' => "This month's top sellers include:\n\n- Premium Bundle Pack\n- Professional Starter Kit\n- Digital Collection\n- Customer Favorites"
                ],
                [
                    'id' => 2,
                    'title' => 'How to Choose the Right Product for Your Needs',
                    'excerpt' => 'Our comprehensive guide helps you select the perfect product from our catalog.',
                    'featured_image' => 'https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=800&h=400&fit=crop',
                    'category_name' => 'Buying Guide',
                    'published_at' => date('Y-m-d', strtotime('-15 days')),
                    'content' => "Choose the right product by:\n\n1. Assessing your needs\n2. Comparing features\n3. Reading reviews\n4. Considering budget\n5. Checking compatibility"
                ],
                [
                    'id' => 3,
                    'title' => 'Customer Reviews Spotlight: Success Stories',
                    'excerpt' => 'Real customers share how our products transformed their experience.',
                    'featured_image' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=800&h=400&fit=crop',
                    'category_name' => 'Reviews',
                    'published_at' => date('Y-m-d', strtotime('-5 days')),
                    'content' => "Customer success stories:\n\n- Exceptional quality ratings\n- Outstanding customer service\n- Fast shipping experiences\n- Product satisfaction"
                ]
            ];
        case 'photography':
            return [
                [
                    'id' => 1,
                    'title' => 'How to Prepare for a Portrait Session',
                    'excerpt' => 'What to wear, what to bring, and the one thing that matters more than either.',
                    'featured_image' => 'https://images.unsplash.com/photo-1554080353-a576cf803bda?w=800&h=400&fit=crop',
                    'category_name' => 'Sessions',
                    'published_at' => $baseDate,
                    'content' => "Get the most from your session:\n\n1. Choose solid colors and simple layers\n2. Bring one outfit change\n3. Arrive ten minutes early\n4. Trust the direction — posing is our job"
                ],
                [
                    'id' => 2,
                    'title' => 'Golden Hour vs. Studio Light: Which Fits Your Shoot?',
                    'excerpt' => 'Two very different looks — and how to pick the one that tells your story.',
                    'featured_image' => 'https://images.unsplash.com/photo-1471341971476-ae15ff5dd4ea?w=800&h=400&fit=crop',
                    'category_name' => 'Behind the Lens',
                    'published_at' => date('Y-m-d', strtotime('-15 days')),
                    'content' => "Choosing your light:\n\n- Golden hour for warmth and movement\n- Studio for clean, consistent headshots\n- Overcast days are secretly perfect\n- We help you decide at booking"
                ],
                [
                    'id' => 3,
                    'title' => 'Why Your Business Needs Fresh Brand Photography',
                    'excerpt' => 'Stock photos can\'t sell what only you do — a half-day brand shoot fills your site for a quarter.',
                    'featured_image' => 'https://images.unsplash.com/photo-1516035069371-29a1b244cc32?w=800&h=400&fit=crop',
                    'category_name' => 'For Business',
                    'published_at' => date('Y-m-d', strtotime('-5 days')),
                    'content' => "Brand photography delivers:\n\n- Authentic images of you and your work\n- A quarter of social content in one shoot\n- Consistent visuals across your site\n- Photos customers actually trust"
                ]
            ];
        default:
            return [
                [
                    'id' => 1,
                    'title' => 'Professional Services Excellence',
                    'excerpt' => 'Delivering exceptional value through our comprehensive service offerings.',
                    'featured_image' => 'https://images.unsplash.com/photo-1497366214040-1e96763ba6a5?w=800&h=400&fit=crop',
                    'category_name' => 'Services',
                    'published_at' => $baseDate,
                    'content' => "Our professional services include:\n\n- Expert consultation\n- Customized solutions\n- Ongoing support\n- Quality assurance"
                ],
                [
                    'id' => 2,
                    'title' => 'Industry Insights and Updates',
                    'excerpt' => 'Stay informed with the latest developments in our field.',
                    'featured_image' => 'https://images.unsplash.com/photo-1504711434969-e33886168f5f?w=800&h=400&fit=crop',
                    'category_name' => 'Industry',
                    'published_at' => date('Y-m-d', strtotime('-15 days')),
                    'content' => "Latest industry updates:\n\n- New technologies\n- Best practices\n- Regulatory changes\n- Market trends"
                ],
                [
                    'id' => 3,
                    'title' => 'Client Success Stories',
                    'excerpt' => 'How our services have made a difference for our clients.',
                    'featured_image' => 'https://images.unsplash.com/photo-1556761175-5973dc0f32e7?w=800&h=400&fit=crop',
                    'category_name' => 'Success',
                    'published_at' => date('Y-m-d', strtotime('-5 days')),
                    'content' => "Client achievements:\n\n- Successful project completions\n- Cost savings realized\n- Efficiency improvements\n- Satisfaction guaranteed"
                ]
            ];
    }
}

/**
 * Generate industry-aware mock shop products for preview
 */
function preview_mock_shop_products($industry) {
    switch ($industry) {
        case 'lawyers':
        case 'lawyers-prestige':
            return [
                [
                    'id' => 1,
                    'name' => 'Legal Consultation Package',
                    'description' => 'Comprehensive 1-hour legal consultation for your business or personal needs.',
                    'price' => '299.00',
                    'sale_price' => '199.00',
                    'product_type' => 'digital',
                    'images' => ['https://images.unsplash.com/photo-1505664194779-8beaceb93744?w=400&h=400&fit=crop']
                ],
                [
                    'id' => 2,
                    'name' => 'Document Review Service',
                    'description' => 'Professional review of contracts, agreements, or legal documents.',
                    'price' => '199.00',
                    'sale_price' => null,
                    'product_type' => 'digital',
                    'images' => ['https://images.unsplash.com/photo-1454165804609-c3a7660588cf?w=400&h=400&fit=crop']
                ],
                [
                    'id' => 3,
                    'name' => 'Contract Template Bundle',
                    'description' => 'Essential legal document templates for small businesses.',
                    'price' => '149.00',
                    'sale_price' => '99.00',
                    'product_type' => 'digital',
                    'images' => ['https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=400&h=400&fit=crop']
                ],
                [
                    'id' => 4,
                    'name' => 'Case Strategy Session',
                    'description' => 'In-depth strategy planning for complex legal matters.',
                    'price' => '599.00',
                    'sale_price' => null,
                    'product_type' => 'digital',
                    'images' => ['https://images.unsplash.com/photo-1555354291-1b090529d6a5?w=400&h=400&fit=crop']
                ]
            ];
        case 'autoshop':
            return [
                [
                    'id' => 1,
                    'name' => 'Complete Oil Change Package',
                    'description' => 'Full oil change service with premium oil and filter replacement.',
                    'price' => '79.99',
                    'sale_price' => '59.99',
                    'product_type' => 'digital',
                    'images' => ['https://images.unsplash.com/photo-1619641493095-686431595ba2?w=400&h=400&fit=crop']
                ],
                [
                    'id' => 2,
                    'name' => 'Brake Inspection Service',
                    'description' => 'Complete brake system inspection with detailed report.',
                    'price' => '99.00',
                    'sale_price' => null,
                    'product_type' => 'digital',
                    'images' => ['https://images.unsplash.com/photo-1555354291-1b090529d6a5?w=400&h=400&fit=crop']
                ],
                [
                    'id' => 3,
                    'name' => 'Tire Rotation & Balance',
                    'description' => 'Professional tire rotation and balancing service.',
                    'price' => '69.99',
                    'sale_price' => '49.99',
                    'product_type' => 'digital',
                    'images' => ['https://images.unsplash.com/photo-1605559424843-9e4c228bf1c2?w=400&h=400&fit=crop']
                ],
                [
                    'id' => 4,
                    'name' => 'Full Vehicle Diagnostic',
                    'description' => 'Complete computer diagnostic of all vehicle systems.',
                    'price' => '149.00',
                    'sale_price' => null,
                    'product_type' => 'digital',
                    'images' => ['https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?w=400&h=400&fit=crop']
                ]
            ];
        case 'hvac':
            return [
                [
                    'id' => 1,
                    'name' => 'AC Tune-Up Package',
                    'description' => 'Complete air conditioning system tune-up and cleaning.',
                    'price' => '149.00',
                    'sale_price' => '99.00',
                    'product_type' => 'digital',
                    'images' => ['https://images.unsplash.com/photo-1534972195531-d754b4b694f0?w=400&h=400&fit=crop']
                ],
                [
                    'id' => 2,
                    'name' => 'Annual Maintenance Plan',
                    'description' => 'Year-round HVAC maintenance with priority service.',
                    'price' => '299.00',
                    'sale_price' => null,
                    'product_type' => 'digital',
                    'images' => ['https://images.unsplash.com/photo-1580041065799-38b98d8d76ce?w=400&h=400&fit=crop']
                ],
                [
                    'id' => 3,
                    'name' => 'Emergency Service Call',
                    'description' => '24/7 emergency HVAC service and repair.',
                    'price' => '199.00',
                    'sale_price' => null,
                    'product_type' => 'digital',
                    'images' => ['https://images.unsplash.com/photo-1584303291485-f48ad5304189?w=400&h=400&fit=crop']
                ],
                [
                    'id' => 4,
                    'name' => 'Air Quality Assessment',
                    'description' => 'Indoor air quality testing and improvement recommendations.',
                    'price' => '179.00',
                    'sale_price' => '149.00',
                    'product_type' => 'digital',
                    'images' => ['https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=400&fit=crop']
                ]
            ];
        case 'ecommerce':
            return [
                [
                    'id' => 1,
                    'name' => 'Premium Bundle Pack',
                    'description' => 'Complete collection of our best-selling digital products.',
                    'price' => '499.00',
                    'sale_price' => '299.00',
                    'product_type' => 'digital',
                    'images' => ['https://images.unsplash.com/photo-1607082348824-0a96f2a4b9da?w=400&h=400&fit=crop']
                ],
                [
                    'id' => 2,
                    'name' => 'Professional Starter Kit',
                    'description' => 'Everything you need to get started with our platform.',
                    'price' => '199.00',
                    'sale_price' => null,
                    'product_type' => 'digital',
                    'images' => ['https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=400&h=400&fit=crop']
                ],
                [
                    'id' => 3,
                    'name' => 'Best Seller Collection',
                    'description' => 'Our most popular products in one convenient package.',
                    'price' => '299.00',
                    'sale_price' => '199.00',
                    'product_type' => 'digital',
                    'images' => ['https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=400&h=400&fit=crop']
                ],
                [
                    'id' => 4,
                    'name' => 'Seasonal Special',
                    'description' => 'Limited edition seasonal products and services.',
                    'price' => '149.00',
                    'sale_price' => '99.00',
                    'product_type' => 'digital',
                    'images' => ['https://images.unsplash.com/photo-1556761175-5973dc0f32e7?w=400&h=400&fit=crop']
                ]
            ];
        default:
            return [
                [
                    'id' => 1,
                    'name' => 'Professional Consultation',
                    'description' => 'Expert consultation service tailored to your needs.',
                    'price' => '299.00',
                    'sale_price' => '199.00',
                    'product_type' => 'digital',
                    'images' => ['https://images.unsplash.com/photo-1497366214040-1e96763ba6a5?w=400&h=400&fit=crop']
                ],
                [
                    'id' => 2,
                    'name' => 'Service Package Basic',
                    'description' => 'Essential services for getting started.',
                    'price' => '199.00',
                    'sale_price' => null,
                    'product_type' => 'digital',
                    'images' => ['https://images.unsplash.com/photo-1504711434969-e33886168f5f?w=400&h=400&fit=crop']
                ],
                [
                    'id' => 3,
                    'name' => 'Premium Service Bundle',
                    'description' => 'Complete service package with all features.',
                    'price' => '499.00',
                    'sale_price' => '399.00',
                    'product_type' => 'digital',
                    'images' => ['https://images.unsplash.com/photo-1556761175-5973dc0f32e7?w=400&h=400&fit=crop']
                ],
                [
                    'id' => 4,
                    'name' => 'Express Service',
                    'description' => 'Fast-track service with priority support.',
                    'price' => '149.00',
                    'sale_price' => null,
                    'product_type' => 'digital',
                    'images' => ['https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?w=400&h=400&fit=crop']
                ]
            ];
    }
}
