import { Head, usePage } from '@inertiajs/react';

export default function Seo({ title, description, url, image }) {
    const { appName } = usePage().props;
    const fullTitle = title ? `${title} — ${appName}` : appName;

    return (
        <Head title={fullTitle}>
            <meta head-key="description" name="description" content={description} />
            <link head-key="canonical" rel="canonical" href={url} />
            <meta head-key="og:title" property="og:title" content={fullTitle} />
            <meta head-key="og:description" property="og:description" content={description} />
            <meta head-key="og:url" property="og:url" content={url} />
            <meta head-key="og:type" property="og:type" content="website" />
            <meta head-key="og:locale" property="og:locale" content="pt_BR" />
            {image ? <meta head-key="og:image" property="og:image" content={image} /> : null}
        </Head>
    );
}
