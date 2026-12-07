import { defineSilarhiDocs } from '@silarhi/docs-kit'

export default defineSilarhiDocs({
    slug: 'picasso-bundle',
    title: 'Picasso Bundle',
    description: 'The missing image component for Symfony: AVIF, WebP, responsive srcset, blur placeholders and lazy loading from one line of Twig.',
    sidebar: [
        { label: 'Getting started', items: [{ autogenerate: { directory: 'getting-started' } }] },
        { label: 'Guides', items: [{ autogenerate: { directory: 'guides' } }] },
        { label: 'Image sources', items: [{ autogenerate: { directory: 'sources' } }] },
        { label: 'Transformers', items: [{ autogenerate: { directory: 'transformers' } }] },
        { label: 'Concepts', items: [{ autogenerate: { directory: 'concepts' } }] },
        { label: 'Reference', items: [{ autogenerate: { directory: 'reference' } }] },
        { label: 'Upgrading', items: [{ autogenerate: { directory: 'upgrading' } }] },
    ],
    // The upgrade guide moved from /upgrade/from-1x/, linked from the 2.x releases and older READMEs
    astro: { redirects: { '/upgrade/from-1x': '/upgrading/2-x/' } },
})
