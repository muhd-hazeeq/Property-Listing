<template>
    <LegalPage title="Terms of use" updated="19 December 2026" :sections="sections" />
</template>

<script setup>
    import LegalPage from '@/Components/LegalPage.vue'

    const sections = [
        {
            heading: 'About this site',
            text: 'ProperLy is a demonstration project, not a licensed real estate agency. Some listings are samples with illustrations instead of photos, and those properties are not really for sale or rent.',
        },
        {
            heading: 'Your account',
            text: 'Use your own email address and keep your password to yourself. You are responsible for what is done with your account.',
        },
        {
            heading: 'Your listings',
            points: [
                'Only list property you own or are allowed to advertise.',
                'Keep the price, details and photos accurate, and mark the listing when it is sold or rented.',
                'Only upload photos you have the right to use. They stay yours; you allow us to store, resize and show them on the site.',
            ],
        },
        {
            heading: 'Not allowed',
            points: [
                'False, misleading, illegal or discriminatory listings.',
                'Spam, harassment, or using people\'s contact details for anything but the property they asked about.',
                'Trying to break, overload or copy data in bulk from the site.',
            ],
        },
        {
            heading: 'Taking things down',
            text: 'We may take down listings or suspend accounts that break these terms. We email the owner the reason when a listing is taken down.',
        },
        {
            heading: 'Deals between users',
            text: 'We only pass on messages. We don\'t check listings, take payments or take part in any deal. Visit the property and check its ownership before you pay anyone, and never pay a deposit for a place you haven\'t seen.',
        },
        {
            heading: 'No guarantee',
            text: 'The site is provided as it is. It may be unavailable, change or close, and we are not responsible for losses from using it, as far as the law allows.',
        },
        {
            heading: 'Law',
            text: 'The laws of Malaysia apply to these terms.',
        },
    ]
</script>
