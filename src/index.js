import { registerBlockType } from '@wordpress/blocks';

import * as ctaBanner from './cta-banner';
import * as heroBanner from './hero-banner';
import * as heroSlide from './hero-slide';
import * as teamMember from './team-member';
import * as accordion from './accordion';
import * as accordionItem from './accordion-item';
import * as downloadsList from './downloads-list';
import * as downloadItem from './download-item';
import * as navCards from './nav-cards';
import * as pageNav from './page-nav';
import * as linkCards from './link-cards';
import * as linkCard from './link-card';
import * as fileCards from './file-cards';
import * as fileCard from './file-card';
import * as latestPosts from './latest-posts';
import * as stats from './stats';
import * as statItem from './stat-item';
import * as form from './form';
import * as formGroup from './form-group';
import * as formField from './form-field';

import './shared.scss';
import './cta-banner/style.scss';
import './hero-banner/style.scss';
import './team-member/style.scss';
import './accordion/style.scss';
import './downloads-list/style.scss';
import './nav-cards/style.scss';
import './page-nav/style.scss';
import './link-cards/style.scss';
import './file-cards/style.scss';
import './latest-posts/style.scss';
import './stats/style.scss';
import './form/style.scss';
import './editor.scss';

const catalog = {
	'cta-banner': [ ctaBanner ],
	'hero-banner': [ heroBanner, heroSlide ],
	'team-member': [ teamMember ],
	accordion: [ accordion, accordionItem ],
	'downloads-list': [ downloadsList, downloadItem ],
	'nav-cards': [ navCards ],
	'page-nav': [ pageNav ],
	'link-cards': [ linkCards, linkCard ],
	'file-cards': [ fileCards, fileCard ],
	'latest-posts': [ latestPosts ],
	stats: [ stats, statItem ],
	form: [ form, formGroup, formField ],
};

const enabled = ( window.wtbfEditor && window.wtbfEditor.enabled ) || Object.keys( catalog );

enabled.forEach( ( slug ) => {
	const blocks = catalog[ slug ] || [];
	blocks.forEach( ( block ) => {
		registerBlockType( block.name, block.settings );
	} );
} );
