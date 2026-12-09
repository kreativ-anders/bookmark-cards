// Cancellation (§ 312k BGB) and withdrawal (§ 356a BGB) without login: mailto buttons, site/plugins/contract-requests
describe('Contract requests', () => {
  beforeEach(() => {
    cy.blockAnalytics();
  });

  it('reaches "Cancel now" from the footer', () => {
    cy.visit('/');
    cy.contains('footer a', 'Cancel contracts here').click();

    cy.contains('#cancel-form a[role="button"]', 'Cancel now')
      .should('have.attr', 'href')
      .and('match', /^mailto:[^?]+\?subject=Cancellation%20of%20my%20Bookmark\.cards%20subscription&body=/);
    cy.get('#cancel-form').should('contain', 'needs a mail program');
  });

  it('reaches "Confirm withdrawal" from the footer', () => {
    cy.visit('/');
    cy.contains('footer a', 'Withdraw from contract').click();

    cy.contains('#withdraw-form a[role="button"]', 'Confirm withdrawal')
      .should('have.attr', 'href')
      .and('match', /^mailto:[^?]+\?subject=Withdrawal%20from%20my%20Bookmark\.cards%20contract&body=/);
  });
});
