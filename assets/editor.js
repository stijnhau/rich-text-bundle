/*
 * TinyMCE set up to offer exactly what the server keeps: the same elements
 * and lengths as src/Format.php (a test compares the two). The app loads
 * TinyMCE itself, with its `lists` and `link` plugins, and adds its own
 * looks, size and extras:
 *
 *     tinymce.init({ ...editorOptions({ format: 'page' }), target, height: 300 });
 */
export const MAX_LENGTH = { post: 20000, page: 50000 };

const POST_ELEMENTS = '#p,div,br,strong/b,em/i,u,s,ul,ol,li,blockquote,a[href|target|rel]';
const ELEMENTS = { post: POST_ELEMENTS, page: `${POST_ELEMENTS},h2,h3,h4` };

const TOOLBAR = 'undo redo | bold italic underline strikethrough | bullist numlist blockquote | link unlink';

/**
 * @param {object} [options]
 * @param {'post'|'page'} [options.format] 'page' adds a heading button
 * @param {string} [options.paragraphLabel] the heading menu's words, translated
 * @param {string} [options.headingLabel]
 * @param {string[]} [options.plugins] the app's own, on top of lists and link
 * @param {string} [options.toolbar] the app's own buttons, put at the end
 */
export function editorOptions({ format = 'post', paragraphLabel = 'Paragraph', headingLabel = 'Heading', plugins = [], toolbar = '' } = {}) {
    return {
        plugins: ['lists', 'link', ...plugins],
        toolbar: [format === 'page' ? 'blocks' : '', TOOLBAR, toolbar].filter(Boolean).join(' | '),
        block_formats: `${paragraphLabel}=p; ${headingLabel}=h3`,
        valid_elements: ELEMENTS[format],
        // TinyMCE underlines with a styled <span>, which the server unwraps.
        formats: { underline: { inline: 'u' } },
        // Keep an address as typed: TinyMCE makes one on this site relative.
        convert_urls: false,
        // Only pages may link within the site; elsewhere "example.com" means https.
        link_assume_external_targets: format === 'post' ? 'https' : false,
        link_target_list: false,
        link_title: false,
        menubar: false,
        branding: false,
        promotion: false,
    };
}
