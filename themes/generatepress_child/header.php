<?php
/**
 * The template for displaying the header.
 *
 * @package GeneratePress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<?php wp_head(); ?>
	<link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/owl-carousel/1.3.3/owl.carousel.min.css'>
	<!--<link rel='stylesheet' href='https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css'> -->
	<!--<script src='https://code.jquery.com/jquery-3.7.0.js'></script>-->
	<script src='https://cdnjs.cloudflare.com/ajax/libs/owl-carousel/1.3.3/owl.carousel.min.js'></script>

	<?php
$host = $_SERVER['HTTP_HOST'];

if (
    strpos($host, 'stg-') === false &&
    strpos($host, 'staging') === false &&
    strpos($host, 'kinsta.cloud') === false
) :
?>
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-6SHKKSZKBC"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', 'G-6SHKKSZKBC');
    </script>

    <!-- Microsoft Clarity -->
    <script type="text/javascript">
        (function(c,l,a,r,i,t,y){
            c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};
            t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;
            y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);
        })(window, document, "clarity", "script", "t7yvups63t");
    </script>

    <!-- Leadsy -->
    <script id="vtag-ai-js" async src="https://r2.leadsy.ai/tag.js"
        data-pid="1yNy7W1auH8fFQgYf" data-version="062024">
    </script>

<?php if ( is_page( 'tm-tagger' ) ) : ?>
	

<script>
	
{
  "@context": "https://schema.org",
  "@type": "SoftwareApplication",
  "name": "tm tagger",
  "applicationCategory": "BrowserApplication",
  "applicationSubCategory": "Marketing Tools",
  "operatingSystem": "Chrome",
  "browserRequirements": "Requires Chrome with Manifest V3 support",
  "description": "Auto-detect your browsing platform and generate UTM campaign URLs from a stored library of destination pages. Free Chrome extension with URL validation, campaign presets, and generation history.",
  "url": "https://thrivemattic.com/tm-tagger/",
  "downloadUrl": "https://chrome.google.com/webstore/detail/tm-tagger/EXTENSION_ID_HERE",
  "screenshot": "https://thrivemattic.com/tm-tagger/screenshot-1-builder.png",
  "softwareVersion": "1.0.0",
  "offers": {
    "@type": "Offer",
    "price": "0",
    "priceCurrency": "USD"
  },
  "author": {
    "@type": "Organization",
    "name": "Thrivemattic",
    "url": "https://thrivemattic.com",
    "description": "AI-native marketing agency specializing in SEO, content strategy, and marketing automation for education and B2B brands."
  },
  "featureList": [
    "Auto-detect browsing platform (22+ platforms)",
    "Generate UTM campaign URLs with one click",
    "URL library with search and favorites",
    "Campaign presets with CSV import/export",
    "URL validation (HTTP status, redirects, duplicate UTM detection)",
    "Generation history with CSV export",
    "Keyboard shortcut (Cmd+Shift+U / Ctrl+Shift+U)",
    "Right-click context menu integration",
    "Privacy-first — all data stored locally"
  ]
}

{
  "@context": "https://schema.org",
  "@type": "BreadcrumbList",
  "itemListElement": [
    {
      "@type": "ListItem",
      "position": 1,
      "name": "Home",
      "item": "https://thrivemattic.com/"
    },
    {
      "@type": "ListItem",
      "position": 2,
      "name": "AI Tools",
      "item": "https://thrivemattic.com/ai-tools/"
    },
    {
      "@type": "ListItem",
      "position": 3,
      "name": "tm tagger",
      "item": "https://thrivemattic.com/tm-tagger/"
    }
  ]
}
{
  "@context": "https://schema.org",
  "@type": "Organization",
  "name": "Thrivemattic",
  "url": "https://thrivemattic.com",
  "logo": "https://thrivemattic.com/wp-content/uploads/thrivemattic-logo.png",
  "sameAs": [
    "https://www.linkedin.com/company/thrivemattic/",
    "https://github.com/sandeepkelvadi"
  ]
}

</script>

<?php endif; ?>


<?php if ( is_page( 'ai-content-engine' ) ) : ?>
	

<script>
  
{
  "@context": "https://schema.org",
  "@type": "Service",
  "name": "AI Content Engine",
  "description": "Done-for-you content system — brand voice guide, competitor playbook, content strategy, 90-day calendar, 20 LinkedIn posts, 10 SEO blog drafts, and Typefully scheduling — delivered in 48 hours.",
  "url": "https://thrivemattic.com/ai-content-engine/",
  "serviceType": "Content Marketing",
  "areaServed": {
    "@type": "Country",
    "name": "India"
  },
  "provider": {
    "@type": "Organization",
    "name": "Thrivemattic",
    "url": "https://thrivemattic.com",
    "logo": "https://thrivemattic.com/wp-content/uploads/thrivemattic-logo.png"
  },
  "hasOfferCatalog": {
    "@type": "OfferCatalog",
    "name": "Content Engine Plans",
    "itemListElement": [
      {
        "@type": "Offer",
        "name": "Content Sprint",
        "description": "Complete content system delivered as branded files — brand voice guide, 10 LinkedIn posts, 5 blog outlines, 90-day calendar.",
        "price": "39999",
        "priceCurrency": "INR",
        "availability": "https://schema.org/InStock",
        "deliveryLeadTime": {
          "@type": "QuantitativeValue",
          "value": "48",
          "unitCode": "HUR"
        }
      },
      {
        "@type": "Offer",
        "name": "Content Engine",
        "description": "Done-for-you content system — 20 LinkedIn posts, 10 SEO blog drafts, brand voice guide, 90-day calendar, loaded and scheduled in Typefully.",
        "price": "79999",
        "priceCurrency": "INR",
        "availability": "https://schema.org/InStock",
        "deliveryLeadTime": {
          "@type": "QuantitativeValue",
          "value": "72",
          "unitCode": "HUR"
        }
      }
    ]
  }
}

{
  "@context": "https://schema.org",
  "@type": "FAQPage",
  "mainEntity": [
    {
      "@type": "Question",
      "name": "Is this just ChatGPT-generated content?",
      "acceptedAnswer": {
        "@type": "Answer",
        "text": "No. Every deliverable is built using proprietary AI systems calibrated on your specific industry, competitors, and brand voice — not generic prompts. We run competitor research, audience analysis, and content gap audits before generating a single word."
      }
    },
    {
      "@type": "Question",
      "name": "Will this actually sound like my brand?",
      "acceptedAnswer": {
        "@type": "Answer",
        "text": "Yes. The intake form captures your brand DNA — tone, vocabulary, audience sophistication level, topics you want to own, and topics to avoid. We also analyze your existing content to match your voice. You review everything before publishing."
      }
    },
    {
      "@type": "Question",
      "name": "What is Typefully and how does scheduling work?",
      "acceptedAnswer": {
        "@type": "Answer",
        "text": "Typefully is a professional LinkedIn and X/Twitter scheduling tool used by thousands of creators and companies. With the Content Engine plan, we load all your LinkedIn posts directly into your Typefully account as drafts, scheduled across 90 days. You simply log in, review each post, and hit Approve to publish."
      }
    },
    {
      "@type": "Question",
      "name": "My industry is very niche. Can you handle that?",
      "acceptedAnswer": {
        "@type": "Answer",
        "text": "We've produced content for healthcare distributors, private universities, cybersecurity firms, life sciences companies, and SaaS startups. The intake process captures your industry context, technical terminology, and buyer personas so the content is specific — not generic."
      }
    },
    {
      "@type": "Question",
      "name": "Can I upgrade from Sprint to Engine later?",
      "acceptedAnswer": {
        "@type": "Answer",
        "text": "Absolutely. We'll credit your full Sprint payment toward the Content Engine within 30 days of purchase. You only pay the difference."
      }
    },
    {
      "@type": "Question",
      "name": "Do I own everything you deliver?",
      "acceptedAnswer": {
        "@type": "Answer",
        "text": "Yes, 100%. Every post, blog draft, template, strategy document, and calendar belongs to you. Nothing is locked behind our platform. Download, edit, and use however you want."
      }
    },
    {
      "@type": "Question",
      "name": "Will AI content hurt my SEO or reputation?",
      "acceptedAnswer": {
        "@type": "Answer",
        "text": "Our content is optimized for both human readers and search engines. Blog drafts target specific keywords with proper heading structure, internal linking suggestions, and meta data. Google's position is clear: quality content ranks regardless of how it was produced."
      }
    },
    {
      "@type": "Question",
      "name": "How is this different from hiring a freelancer or agency?",
      "acceptedAnswer": {
        "@type": "Answer",
        "text": "A freelancer takes 2–4 weeks and charges significantly more for similar scope. An agency charges lakhs per month with a 3-month minimum. You get comparable or better output in 48 hours for a fraction of the cost — and you own everything."
      }
    },
    {
      "@type": "Question",
      "name": "What happens after 90 days?",
      "acceptedAnswer": {
        "@type": "Answer",
        "text": "Your content, calendar, and brand voice guide are yours forever. When you're ready for fresh content, you can re-order a Sprint or Engine anytime — or ask about monthly content plans for ongoing publishing."
      }
    },
    {
      "@type": "Question",
      "name": "Can I talk to someone before buying?",
      "acceptedAnswer": {
        "@type": "Answer",
        "text": "Of course. While most clients get started directly through the intake form, we understand this purchase may need a conversation first. Book a free 15-minute call and we'll walk you through exactly what you'll get."
      }
    }
  ]
}


{
  "@context": "https://schema.org",
  "@type": "HowTo",
  "name": "How to Get Your AI Content Engine",
  "description": "Three steps to a complete content system — delivered in 48 hours.",
  "totalTime": "PT48H",
  "step": [
    {
      "@type": "HowToStep",
      "position": 1,
      "name": "Choose Your Plan",
      "text": "Pick Content Sprint (files delivered) or Content Engine (files + loaded into Typefully, a professional LinkedIn scheduling tool)."
    },
    {
      "@type": "HowToStep",
      "position": 2,
      "name": "Tell Us About Your Business",
      "text": "A 5-minute intake form captures your website, industry, audience, competitors, tone, and goals."
    },
    {
      "@type": "HowToStep",
      "position": 3,
      "name": "Review, Approve & Publish",
      "text": "Content Engine: posts are pre-loaded in Typefully — review, approve, done. Content Sprint: download your branded files and publish on your own schedule."
    }
  ]
}


{
  "@context": "https://schema.org",
  "@type": "BreadcrumbList",
  "itemListElement": [
    {
      "@type": "ListItem",
      "position": 1,
      "name": "Home",
      "item": "https://thrivemattic.com/"
    },
    {
      "@type": "ListItem",
      "position": 2,
      "name": "Services",
      "item": "https://thrivemattic.com/services/"
    },
    {
      "@type": "ListItem",
      "position": 3,
      "name": "AI Content Engine",
      "item": "https://thrivemattic.com/ai-content-engine/"
    }
  ]
}



{
  "@context": "https://schema.org",
  "@type": "Organization",
  "name": "Thrivemattic",
  "url": "https://thrivemattic.com",
  "logo": "https://thrivemattic.com/wp-content/uploads/thrivemattic-logo.png",
  "sameAs": [
    "https://www.linkedin.com/company/thrivemattic/",
    "https://twitter.com/thrivemattic",
    "https://github.com/sandeepkelvadi"
  ]
}
</script>

<?php endif; ?>

<?php endif; ?>



</head>

<body <?php body_class(); ?> <?php generate_do_microdata( 'body' ); ?>>

	<?php
	/**
	 * wp_body_open hook.
	 *
	 * @since 2.3
	 */
	do_action( 'wp_body_open' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core WP hook.

	// Include the custom header template
	get_template_part( 'custom_header' );

	/**
	 * generate_after_header hook.
	 *
	 * @since 0.1
	 *
	 * @hooked generate_featured_page_header - 10
	 */
	do_action( 'generate_after_header' );
	?>
</rewritten_file>