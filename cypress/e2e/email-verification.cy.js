// Email verification on the account page (information only). Test accounts use example.com,
// the mail guard never sends there, so no mail leaves the machine.
describe('Email verification', () => {
  const password = 'Password123';
  let email;

  beforeEach(() => {
    cy.uniqueEmail('cy-verify').then((e) => { email = e; });
  });

  it('shows the status and sends a link from the account page', () => {
    cy.register(email, password);
    cy.visit('/user');

    cy.contains('Not verified').should('be.visible');

    // existing forms are unchanged
    cy.get('input[name="email"]').should('exist');
    cy.get('#password').should('exist');
    cy.get('input[name="update"]').should('have.length', 2);

    // the time trap needs a moment between rendering and sending
    cy.wait(2100);
    cy.get('input[name="verify"]').click();

    // the registration already sent a link, so the account page says so
    cy.contains(/We (sent|already sent) you a link/).should('be.visible');

    cy.deleteAccount(password);
  });

  it('explains an invalid link', () => {
    cy.visit('/verify?user=nobody&token=wrong');

    cy.location('pathname').should('eq', '/login');
    cy.contains('This link is invalid or expired').should('be.visible');
  });
});
