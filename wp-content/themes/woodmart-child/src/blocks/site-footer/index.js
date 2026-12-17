(function(wp) {
    var registerBlockType = wp.blocks.registerBlockType;
    var createElement = wp.element.createElement;
    var useState = wp.element.useState;
    var Fragment = wp.element.Fragment;
    var __ = wp.i18n.__;
    var useBlockProps = wp.blockEditor.useBlockProps;
    var InspectorControls = wp.blockEditor.InspectorControls;
    var MediaUpload = wp.blockEditor.MediaUpload;
    var MediaUploadCheck = wp.blockEditor.MediaUploadCheck;
    var PanelBody = wp.components.PanelBody;
    var TextControl = wp.components.TextControl;
    var TextareaControl = wp.components.TextareaControl;
    var ToggleControl = wp.components.ToggleControl;
    var SelectControl = wp.components.SelectControl;
    var Button = wp.components.Button;
    var ServerSideRender = wp.serverSideRender;

    var TRUST_ICON_OPTIONS = [
        { label: __('Delivery Truck', 'woodmart-child'), value: 'truck' },
        { label: __('Payment Card', 'woodmart-child'), value: 'card' },
        { label: __('Support Headset', 'woodmart-child'), value: 'headset' },
        { label: __('Warranty Award', 'woodmart-child'), value: 'warranty' },
        { label: __('Shield Check', 'woodmart-child'), value: 'shield' },
        { label: __('Easy Returns', 'woodmart-child'), value: 'return' },
        { label: __('Secure Lock', 'woodmart-child'), value: 'lock' },
        { label: __('Verified Check', 'woodmart-child'), value: 'check' }
    ];

    var DEFAULT_TRUST_ITEMS = [
        { icon: 'truck', title: 'FAST DELIVERY', subtitle: 'Across Morocco' },
        { icon: 'card', title: 'SECURE PAYMENT', subtitle: 'CMI, cards & more' },
        { icon: 'headset', title: '24/7 SUPPORT', subtitle: "We're here to help" },
        { icon: 'warranty', title: 'OFFICIAL WARRANTY', subtitle: 'Genuine products' }
    ];

    var DEFAULT_PROMISE_LINKS = [
        { title: 'Certified Quality Standard', url: '/about-us/' },
        { title: '1-Year Official Warranty', url: '/faqs/' },
        { title: 'Cash on Delivery & Payment', url: '/shipping/' },
        { title: '7-Day Easy Returns', url: '/faqs/' }
    ];

    var DEFAULT_HELP_LINKS = [
        { title: 'Track Your Order', url: '/track-order/' },
        { title: 'Delivery & Shipping', url: '/shipping/' },
        { title: 'Frequently Asked Questions', url: '/faqs/' },
        { title: 'My Account & Orders', url: '/my-account/' }
    ];

    var DEFAULT_ABOUT_LINKS = [
        { title: 'About Qoralink', url: '/about-us/' },
        { title: 'Contact & Support', url: '/contact-us/' },
        { title: 'Privacy Policy', url: '/privacy-policy-2/' },
        { title: 'Terms & Conditions', url: '/privacy-policy-2/' }
    ];

    var CARD_STYLE = {
        padding: '10px 12px',
        background: '#f8fafc',
        border: '1px solid #e2e8f0',
        borderRadius: '8px',
        marginBottom: '10px'
    };

    registerBlockType('qora/site-footer', {
        title: __('Qoralink Footer', 'woodmart-child'),
        description: __('Global responsive footer with trust bar, brand column, categories, promise & trust, help & orders, and about & legal.', 'woodmart-child'),
        category: 'qoralink',
        icon: 'layout',
        supports: {
            html: false,
            align: ['full'],
            default: 'full'
        },
        edit: function(props) {
            var attributes = props.attributes;
            var setAttributes = props.setAttributes;
            var isSelected = props.isSelected;

            var showTrustBar = attributes.showTrustBar !== false;
            var trustItems = Array.isArray(attributes.trustItems) ? attributes.trustItems : DEFAULT_TRUST_ITEMS;
            var logoUrl = attributes.logoUrl !== undefined ? attributes.logoUrl : '';
            var logoAlt = attributes.logoAlt !== undefined ? attributes.logoAlt : 'Qoralink';
            var brandDescription = attributes.brandDescription !== undefined ? attributes.brandDescription : '';
            var contactAddress = attributes.contactAddress !== undefined ? attributes.contactAddress : '';
            var contactPhone = attributes.contactPhone !== undefined ? attributes.contactPhone : '';
            var contactEmail = attributes.contactEmail !== undefined ? attributes.contactEmail : '';
            var copyrightBrand = attributes.copyrightBrand !== undefined ? attributes.copyrightBrand : 'Qoralink';
            var copyrightText = attributes.copyrightText !== undefined ? attributes.copyrightText : '';

            var promiseLinks = Array.isArray(attributes.promiseTrustLinks) ? attributes.promiseTrustLinks : DEFAULT_PROMISE_LINKS;
            var helpLinks = Array.isArray(attributes.helpOrdersLinks) ? attributes.helpOrdersLinks : DEFAULT_HELP_LINKS;
            var aboutLinks = Array.isArray(attributes.aboutLegalLinks) ? attributes.aboutLegalLinks : DEFAULT_ABOUT_LINKS;

            var stateQuick = useState(false);
            var showQuickEdit = stateQuick[0];
            var setShowQuickEdit = stateQuick[1];

            var updateListItem = function(attrKey, list, index, field, value) {
                var updated = list.map(function(item, i) {
                    if (i !== index) return item;
                    var patch = {};
                    patch[field] = value;
                    return Object.assign({}, item, patch);
                });
                var payload = {};
                payload[attrKey] = updated;
                setAttributes(payload);
            };

            var addListItem = function(attrKey, list, newItem) {
                var payload = {};
                payload[attrKey] = list.concat([newItem]);
                setAttributes(payload);
            };

            var removeListItem = function(attrKey, list, index) {
                var payload = {};
                payload[attrKey] = list.filter(function(_, i) { return i !== index; });
                setAttributes(payload);
            };

            var renderLinkColumnPanel = function(panelTitle, titleAttr, defaultTitle, linksAttr, links, addLabel) {
                var colTitle = attributes[titleAttr] !== undefined ? attributes[titleAttr] : defaultTitle;
                return createElement(
                    PanelBody,
                    { title: panelTitle, initialOpen: false },
                    createElement(TextControl, {
                        label: __('Column Title', 'woodmart-child'),
                        value: colTitle,
                        onChange: function(val) {
                            var patch = {};
                            patch[titleAttr] = val;
                            setAttributes(patch);
                        }
                    }),
                    links.map(function(item, idx) {
                        return createElement(
                            'div',
                            { key: idx, style: CARD_STYLE },
                            createElement(TextControl, {
                                label: __('Link Title', 'woodmart-child'),
                                value: item.title || '',
                                onChange: function(val) { updateListItem(linksAttr, links, idx, 'title', val); }
                            }),
                            createElement(TextControl, {
                                label: __('URL', 'woodmart-child'),
                                value: item.url || '',
                                onChange: function(val) { updateListItem(linksAttr, links, idx, 'url', val); }
                            }),
                            createElement(Button, {
                                isDestructive: true,
                                variant: 'link',
                                size: 'small',
                                onClick: function() { removeListItem(linksAttr, links, idx); }
                            }, __('Remove Link', 'woodmart-child'))
                        );
                    }),
                    createElement(Button, {
                        variant: 'secondary',
                        size: 'small',
                        onClick: function() { addListItem(linksAttr, links, { title: __('New Link', 'woodmart-child'), url: '#' }); },
                        style: { width: '100%', justifyContent: 'center', marginTop: '6px' }
                    }, addLabel)
                );
            };

            var blockProps = useBlockProps({ className: 'qora-editor-footer-wrap' });

            return createElement(
                Fragment,
                null,
                createElement(
                    InspectorControls,
                    null,

                    // 1. Top Trust Bar Panel
                    createElement(
                        PanelBody,
                        { title: __('Top Trust Bar', 'woodmart-child'), initialOpen: true },
                        createElement(ToggleControl, {
                            label: __('Display Top Guarantees / Trust Bar', 'woodmart-child'),
                            checked: showTrustBar,
                            onChange: function(val) { setAttributes({ showTrustBar: val }); }
                        }),
                        showTrustBar && trustItems.map(function(item, idx) {
                            return createElement(
                                'div',
                                { key: idx, style: CARD_STYLE },
                                createElement(SelectControl, {
                                    label: __('Item ', 'woodmart-child') + (idx + 1) + __(' Icon', 'woodmart-child'),
                                    value: item.icon || 'check',
                                    options: TRUST_ICON_OPTIONS,
                                    onChange: function(val) { updateListItem('trustItems', trustItems, idx, 'icon', val); }
                                }),
                                createElement(TextControl, {
                                    label: __('Title', 'woodmart-child'),
                                    value: item.title || '',
                                    onChange: function(val) { updateListItem('trustItems', trustItems, idx, 'title', val); }
                                }),
                                createElement(TextControl, {
                                    label: __('Subtitle', 'woodmart-child'),
                                    value: item.subtitle || '',
                                    onChange: function(val) { updateListItem('trustItems', trustItems, idx, 'subtitle', val); }
                                }),
                                createElement(Button, {
                                    isDestructive: true,
                                    variant: 'link',
                                    size: 'small',
                                    onClick: function() { removeListItem('trustItems', trustItems, idx); }
                                }, __('Remove Item', 'woodmart-child'))
                            );
                        }),
                        showTrustBar && createElement(
                            'div',
                            { style: { display: 'flex', gap: '8px', flexWrap: 'wrap', marginTop: '6px' } },
                            createElement(Button, {
                                variant: 'secondary',
                                size: 'small',
                                onClick: function() {
                                    addListItem('trustItems', trustItems, {
                                        icon: 'check',
                                        title: __('NEW GUARANTEE', 'woodmart-child'),
                                        subtitle: __('Short description', 'woodmart-child')
                                    });
                                }
                            }, __('+ Add Trust Item', 'woodmart-child')),
                            createElement(Button, {
                                variant: 'link',
                                size: 'small',
                                onClick: function() { setAttributes({ trustItems: DEFAULT_TRUST_ITEMS.slice() }); }
                            }, __('Reset Defaults', 'woodmart-child'))
                        )
                    ),

                    // 2. Brand & Contact Info
                    createElement(
                        PanelBody,
                        { title: __('Brand, Logo & Contact', 'woodmart-child'), initialOpen: false },
                        createElement(
                            'div',
                            { style: { display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '12px', flexWrap: 'wrap' } },
                            createElement(MediaUploadCheck, null,
                                createElement(MediaUpload, {
                                    onSelect: function(media) { setAttributes({ logoUrl: media.url }); },
                                    allowedTypes: ['image'],
                                    render: function(obj) {
                                        return createElement(Button, { variant: 'secondary', size: 'small', onClick: obj.open },
                                            logoUrl ? __('Replace Logo Image', 'woodmart-child') : __('Upload Custom Logo', 'woodmart-child')
                                        );
                                    }
                                })
                            ),
                            logoUrl && createElement(Button, {
                                isDestructive: true,
                                variant: 'link',
                                size: 'small',
                                onClick: function() { setAttributes({ logoUrl: '' }); }
                            }, __('Reset Default', 'woodmart-child'))
                        ),
                        createElement(TextControl, {
                            label: __('Logo Image URL (empty = default Qoralink logo)', 'woodmart-child'),
                            value: logoUrl,
                            onChange: function(val) { setAttributes({ logoUrl: val }); }
                        }),
                        createElement(TextControl, {
                            label: __('Logo Alt Text', 'woodmart-child'),
                            value: logoAlt,
                            onChange: function(val) { setAttributes({ logoAlt: val }); }
                        }),
                        createElement(TextareaControl, {
                            label: __('Brand Description', 'woodmart-child'),
                            value: brandDescription,
                            rows: 3,
                            onChange: function(val) { setAttributes({ brandDescription: val }); }
                        }),
                        createElement(TextControl, {
                            label: __('Location / Delivery Line', 'woodmart-child'),
                            value: contactAddress,
                            onChange: function(val) { setAttributes({ contactAddress: val }); }
                        }),
                        createElement(TextControl, {
                            label: __('Phone Number', 'woodmart-child'),
                            value: contactPhone,
                            onChange: function(val) { setAttributes({ contactPhone: val }); }
                        }),
                        createElement(TextControl, {
                            label: __('Email Address', 'woodmart-child'),
                            value: contactEmail,
                            onChange: function(val) { setAttributes({ contactEmail: val }); }
                        })
                    ),

                    // 3. Social Media Links
                    createElement(
                        PanelBody,
                        { title: __('Social Media Links', 'woodmart-child'), initialOpen: false },
                        createElement(ToggleControl, {
                            label: __('Show Social Media Icons', 'woodmart-child'),
                            checked: attributes.showSocials !== false,
                            onChange: function(val) { setAttributes({ showSocials: val }); }
                        }),
                        createElement(TextControl, {
                            label: __('Facebook URL', 'woodmart-child'),
                            value: attributes.socialFacebook || '',
                            onChange: function(val) { setAttributes({ socialFacebook: val }); }
                        }),
                        createElement(TextControl, {
                            label: __('Instagram URL', 'woodmart-child'),
                            value: attributes.socialInstagram || '',
                            onChange: function(val) { setAttributes({ socialInstagram: val }); }
                        }),
                        createElement(TextControl, {
                            label: __('WhatsApp URL', 'woodmart-child'),
                            value: attributes.socialWhatsapp || '',
                            onChange: function(val) { setAttributes({ socialWhatsapp: val }); }
                        }),
                        createElement(TextControl, {
                            label: __('LinkedIn URL', 'woodmart-child'),
                            value: attributes.socialLinkedin || '',
                            onChange: function(val) { setAttributes({ socialLinkedin: val }); }
                        })
                    ),

                    // 4. Categories Column
                    createElement(
                        PanelBody,
                        { title: __('Categories Column', 'woodmart-child'), initialOpen: false },
                        createElement(TextControl, {
                            label: __('Column Title', 'woodmart-child'),
                            value: attributes.categoriesTitle !== undefined ? attributes.categoriesTitle : 'CATEGORIES',
                            onChange: function(val) { setAttributes({ categoriesTitle: val }); }
                        }),
                        createElement('p', { style: { fontSize: '12px', color: '#64748B', margin: '4px 0 0' } },
                            __('Categories automatically populate from WooCommerce parent product categories.', 'woodmart-child')
                        )
                    ),

                    // 5. Link Columns
                    renderLinkColumnPanel(
                        __('Our Promise & Trust Column', 'woodmart-child'),
                        'promiseTrustTitle',
                        'OUR PROMISE & TRUST',
                        'promiseTrustLinks',
                        promiseLinks,
                        __('+ Add Promise Link', 'woodmart-child')
                    ),
                    renderLinkColumnPanel(
                        __('Help & Orders Column', 'woodmart-child'),
                        'helpOrdersTitle',
                        'HELP & ORDERS',
                        'helpOrdersLinks',
                        helpLinks,
                        __('+ Add Help Link', 'woodmart-child')
                    ),
                    renderLinkColumnPanel(
                        __('About & Legal Column', 'woodmart-child'),
                        'aboutLegalTitle',
                        'ABOUT & LEGAL',
                        'aboutLegalLinks',
                        aboutLinks,
                        __('+ Add Legal Link', 'woodmart-child')
                    ),

                    // 6. Copyright Bar
                    createElement(
                        PanelBody,
                        { title: __('Copyright Bar', 'woodmart-child'), initialOpen: false },
                        createElement(TextControl, {
                            label: __('Brand Name', 'woodmart-child'),
                            value: copyrightBrand,
                            onChange: function(val) { setAttributes({ copyrightBrand: val }); }
                        }),
                        createElement(TextControl, {
                            label: __('Copyright Statement', 'woodmart-child'),
                            value: copyrightText,
                            onChange: function(val) { setAttributes({ copyrightText: val }); }
                        })
                    )
                ),

                // Canvas Preview & Inline Quick Edit
                createElement(
                    'div',
                    blockProps,
                    createElement(
                        'div',
                        {
                            style: {
                                background: '#07132B',
                                color: '#fff',
                                padding: '8px 14px',
                                borderRadius: '8px',
                                marginBottom: '8px',
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'space-between',
                                fontSize: '12px',
                                gap: '8px'
                            }
                        },
                        createElement('span', null, __('✏️ Qoralink Global Footer — Edit below or in Right Sidebar (Block tab):', 'woodmart-child')),
                        isSelected && createElement(Button, {
                            size: 'small',
                            variant: showQuickEdit ? 'primary' : 'secondary',
                            onClick: function() { setShowQuickEdit(!showQuickEdit); }
                        }, showQuickEdit ? __('Hide Quick Edit', 'woodmart-child') : __('Quick Edit Footer', 'woodmart-child'))
                    ),
                    isSelected && showQuickEdit && createElement(
                        'div',
                        {
                            style: {
                                background: '#f8fafc',
                                border: '1px solid #cbd5e1',
                                borderRadius: '10px',
                                padding: '16px',
                                marginBottom: '12px'
                            }
                        },
                        createElement(
                            'div',
                            { style: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '10px' } },
                            createElement('strong', { style: { fontSize: '13px', color: '#07132B' } }, __('Top Trust Bar Items', 'woodmart-child')),
                            createElement(Button, {
                                variant: 'secondary',
                                size: 'small',
                                onClick: function() {
                                    addListItem('trustItems', trustItems, {
                                        icon: 'check',
                                        title: __('NEW GUARANTEE', 'woodmart-child'),
                                        subtitle: __('Short description', 'woodmart-child')
                                    });
                                }
                            }, __('+ Add Trust Item', 'woodmart-child'))
                        ),
                        createElement(
                            'div',
                            {
                                style: {
                                    display: 'grid',
                                    gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))',
                                    gap: '10px',
                                    marginBottom: '14px'
                                }
                            },
                            trustItems.map(function(item, idx) {
                                return createElement(
                                    'div',
                                    {
                                        key: idx,
                                        style: {
                                            background: '#ffffff',
                                            border: '1px solid #e2e8f0',
                                            borderRadius: '8px',
                                            padding: '10px'
                                        }
                                    },
                                    createElement(SelectControl, {
                                        label: __('Item ', 'woodmart-child') + (idx + 1) + __(' Icon', 'woodmart-child'),
                                        value: item.icon || 'check',
                                        options: TRUST_ICON_OPTIONS,
                                        onChange: function(val) { updateListItem('trustItems', trustItems, idx, 'icon', val); }
                                    }),
                                    createElement(TextControl, {
                                        label: __('Title', 'woodmart-child'),
                                        value: item.title || '',
                                        onChange: function(val) { updateListItem('trustItems', trustItems, idx, 'title', val); }
                                    }),
                                    createElement(TextControl, {
                                        label: __('Subtitle', 'woodmart-child'),
                                        value: item.subtitle || '',
                                        onChange: function(val) { updateListItem('trustItems', trustItems, idx, 'subtitle', val); }
                                    }),
                                    createElement(Button, {
                                        isDestructive: true,
                                        variant: 'link',
                                        size: 'small',
                                        onClick: function() { removeListItem('trustItems', trustItems, idx); }
                                    }, __('Remove', 'woodmart-child'))
                                );
                            })
                        ),
                        createElement(
                            'div',
                            {
                                style: {
                                    borderTop: '1px solid #e2e8f0',
                                    paddingTop: '12px',
                                    display: 'grid',
                                    gridTemplateColumns: '1fr 1fr',
                                    gap: '12px'
                                }
                            },
                            createElement(TextControl, {
                                label: __('Copyright Brand Name', 'woodmart-child'),
                                value: copyrightBrand,
                                onChange: function(val) { setAttributes({ copyrightBrand: val }); }
                            }),
                            createElement(TextControl, {
                                label: __('Copyright Statement', 'woodmart-child'),
                                value: copyrightText,
                                onChange: function(val) { setAttributes({ copyrightText: val }); }
                            }),
                            createElement(TextControl, {
                                label: __('Logo Alt Text', 'woodmart-child'),
                                value: logoAlt,
                                onChange: function(val) { setAttributes({ logoAlt: val }); }
                            }),
                            createElement(
                                'div',
                                { style: { display: 'flex', alignItems: 'flex-end', gap: '8px', paddingBottom: '8px' } },
                                createElement(MediaUploadCheck, null,
                                    createElement(MediaUpload, {
                                        onSelect: function(media) { setAttributes({ logoUrl: media.url }); },
                                        allowedTypes: ['image'],
                                        render: function(obj) {
                                            return createElement(Button, { variant: 'secondary', onClick: obj.open },
                                                logoUrl ? __('Replace Footer Logo', 'woodmart-child') : __('Upload Footer Logo', 'woodmart-child')
                                            );
                                        }
                                    })
                                ),
                                logoUrl && createElement(Button, {
                                    isDestructive: true,
                                    variant: 'link',
                                    onClick: function() { setAttributes({ logoUrl: '' }); }
                                }, __('Reset Default', 'woodmart-child'))
                            )
                        )
                    ),
                    createElement(
                        'div',
                        { style: { pointerEvents: 'none' } },
                        createElement(ServerSideRender, {
                            block: 'qora/site-footer',
                            attributes: attributes
                        })
                    )
                )
            );
        },
        save: function() {
            return null;
        }
    });
})(window.wp);
