<template>
    <LegalPage title="Privacy policy" updated="19 December 2026" :sections="sections" />
</template>

<script setup>
    import LegalPage from '@/Components/LegalPage.vue'

    // Describes what the app really does. Keep it in step with the code.
    const sections = [
        {
            heading: 'What we store',
            points: [
                'Your account: name, email address and password. The password is stored scrambled (hashed), so we can\'t read it.',
                'Your listings: the details, address, map pin and photos you add.',
                'Enquiries you send: your message and, if you give it, your phone number.',
                'Listings and searches you save.',
                'While you use the site: your IP address and browser type, to keep you logged in and to stop abuse.',
            ],
        },
        {
            heading: 'Who can see it',
            points: [
                'Everyone can see a published listing, including its full address, map pin and photos. Your name and email are not shown on it.',
                'When you send an enquiry, the property\'s owner gets your name, email address, message and phone number if you gave one.',
                'Our administrators can see accounts and published listings, to deal with abuse.',
                'We don\'t sell your data or use it for advertising.',
            ],
        },
        {
            heading: 'Photos',
            text: 'Phones often hide details in photos, such as where they were taken. We remove these before storing your photo.',
        },
        {
            heading: 'Emails',
            text: 'We email you to confirm your address, reset your password, pass on enquiries, tell you about a decision on your listing, and send alerts for searches you save. You can pause search alerts on the Saved page.',
        },
        {
            heading: 'Cookies',
            text: 'We only use cookies the site needs: to keep you logged in and to protect forms. There are no advertising or tracking cookies.',
        },
        {
            heading: 'Other services',
            text: 'Companies that host the site, store its photos and deliver its emails process data for us. Your browser also loads maps from OpenStreetMap and fonts from Bunny Fonts, which see your IP address when it does.',
        },
        {
            heading: 'Where it is stored',
            text: 'Outside Malaysia. The site and its database are in Singapore, photos are stored in the Asia-Pacific region, and our email service keeps its records in the United States.',
        },
        {
            heading: 'How long we keep it',
            text: 'Until you delete it. Deleting your account on the Profile page also deletes your listings, their photos, your saved items and the enquiries you sent or received. Backup copies may last a little longer.',
        },
        {
            heading: 'Your rights',
            text: 'Under Malaysia\'s Personal Data Protection Act 2010 you can ask to see, correct or delete your personal data, or withdraw your consent. You can change most of it yourself on the Profile and My listings pages.',
        },
    ]
</script>
